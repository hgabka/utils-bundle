<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl\Permission;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\ORMInvalidArgumentException;
use Hgabka\UtilsBundle\Entity\AclChangeset;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Hgabka\UtilsBundle\Entity\Role;
use Hgabka\UtilsBundle\Helper\Shell\Shell;
use Hgabka\UtilsBundle\Model\AbstractUser;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Acl\Domain\RoleSecurityIdentity;
use Symfony\Component\Security\Acl\Exception\AclAlreadyExistsException;
use Symfony\Component\Security\Acl\Exception\AclNotFoundException;
use Symfony\Component\Security\Acl\Model\AclInterface;
use Symfony\Component\Security\Acl\Model\AuditableEntryInterface;
use Symfony\Component\Security\Acl\Model\MutableAclInterface;
use Symfony\Component\Security\Acl\Model\MutableAclProviderInterface;
use Symfony\Component\Security\Acl\Model\ObjectIdentityRetrievalStrategyInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function is_string;

/**
 * Helper to manage the permissions on a certain entity.
 */
class PermissionAdmin
{
    public const string ADD = 'ADD';
    public const string DELETE = 'DEL';

    protected ?EntityInterface $resource = null;

    protected ?PermissionMapInterface $permissionMap = null;

    /** @var null|array<string, MaskBuilder> */
    protected ?array $permissions = null;

    /**
     * Constructor.
     *
     * @param EntityManager                            $em                   The EntityManager
     * @param ObjectIdentityRetrievalStrategyInterface $oidRetrievalStrategy The object retrieval strategy
     */
    public function __construct(
        protected EntityManager $em,
        protected TokenStorageInterface $tokenStorage,
        protected MutableAclProviderInterface $aclProvider,
        protected ObjectIdentityRetrievalStrategyInterface $oidRetrievalStrategy,
        protected EventDispatcherInterface $eventDispatcher,
        protected Shell $shellHelper,
        protected KernelInterface $kernel,
    ) {
    }

    /**
     * Initialize permission admin with specified entity.
     *
     * @param PermissionMapInterface $permissionMap The permission map to use
     */
    public function initialize(EntityInterface $resource, PermissionMapInterface $permissionMap): void
    {
        $this->resource = $resource;
        $this->permissionMap = $permissionMap;
        $this->permissions = [];

        // Init permissions
        try {
            $objectIdentity = $this->oidRetrievalStrategy->getObjectIdentity($this->resource);
            // @var $acl AclInterface
            $acl = $this->aclProvider->findAcl($objectIdentity);
            $objectAces = $acl->getObjectAces();
            // @var $ace AuditableEntryInterface
            foreach ($objectAces as $ace) {
                $securityIdentity = $ace->getSecurityIdentity();
                if ($securityIdentity instanceof RoleSecurityIdentity) {
                    $this->permissions[$securityIdentity->getRole()] = new MaskBuilder($ace->getMask());
                }
            }
        } catch (AclNotFoundException $e) {
            // No Acl found - do nothing (or should we initialize with default values here?)
        }
    }

    /**
     * Get permissions.
     *
     * @return null|MaskBuilder[]
     */
    public function getPermissions(): ?array
    {
        return $this->permissions;
    }

    /**
     * Get permission for specified role.
     *
     * @param Role|string $role
     */
    public function getPermission(Role|string $role): ?MaskBuilder
    {
        if ($role instanceof Role) {
            $role = $role->getRole();
        }

        if (is_string($role) && isset($this->permissions[$role])) {
            return $this->permissions[$role];
        }

        return null;
    }

    /**
     * Get all roles.
     *
     * @return Role[]
     */
    public function getAllRoles(): array
    {
        return $this->em->getRepository(Role::class)->findAll();
    }

    /**
     * Get all manageable roles for pages.
     *
     * @return Role[]
     */
    public function getManageableRolesForPages(): mixed
    {
        $rolesQb = $this->em->getRepository(Role::class)->createQueryBuilder('r');

        if (($token = $this->tokenStorage->getToken()) && ($user = $token->getUser())) {
            if (!$user instanceof AbstractUser || !$user->isSuperAdmin()) {
                $rolesQb->andWhere('r.role <> :super')->setParameter('super', 'ROLE_SUPER_ADMIN');
            }
        }

        return $rolesQb->getQuery()->getResult();
    }

    /**
     * Get possible permissions.
     */
    /**
     * @return array<string, string>
     */
    public function getPossiblePermissions(): array
    {
        return $this->permissionMap->getPossiblePermissions();
    }

    /**
     * Handle form entry of permission changes.
     *
     * @throws BadRequestException
     * @throws AclAlreadyExistsException
     * @throws InvalidArgumentException
     * @throws ORMException
     * @throws ORMInvalidArgumentException
     * @throws UniqueConstraintViolationException
     */
    public function bindRequest(Request $request): bool
    {
        $changes = $request->request->all('permission-hidden-fields');

        if (empty($changes) || null === $this->resource) {
            return true;
        }

        // Just apply the changes to the current node (non recursively)
        $this->applyAclChangeset($this->resource, $changes, false);

        // Apply recursively (on request)
        $applyRecursive = $request->request->get('applyRecursive');
        if ($applyRecursive) {
            // Serialize changes & store them in DB
            $user = $this->tokenStorage->getToken()?->getUser();
            if (null !== $user) {
                $this->createAclChangeSet($this->resource, $changes, $user);
            }

            $cmd = 'php ' . $this->kernel->getProjectDir() . '/bin/console hgabka:acl:apply';
            $cmd .= ' --env=' . $this->kernel->getEnvironment();

            $this->shellHelper->runInBackground($cmd);
        }

        return true;
    }

    /**
     * Create a new ACL changeset.
     *
     * @param EntityInterface                                $entity  The entity
     * @param array<string, array<string, list<int|string>>> $changes
     *
     * @throws ORMException
     * @throws ORMInvalidArgumentException
     * @throws UniqueConstraintViolationException
     */
    public function createAclChangeSet(EntityInterface $entity, array $changes, UserInterface $user): AclChangeset
    {
        $aclChangeset = new AclChangeset();
        $aclChangeset->setRef($entity);
        $aclChangeset->setChangeset($changes);
        // @var $user BaseUser
        $aclChangeset->setUser($user);
        $this->em->persist($aclChangeset);
        $this->em->flush();

        return $aclChangeset;
    }

    /**
     * Apply the specified ACL changeset.
     */
    /**
     * @param null|array<string, array<string, list<int|string>>> $changeset
     *
     * @throws AclAlreadyExistsException
     * @throws InvalidArgumentException
     */
    public function applyAclChangeset(EntityInterface $entity, ?array $changeset, bool $recursive = true): void
    {
        if ($recursive) {
            if (!method_exists($entity, 'getChildren')) {
                return;
            }

            // Iterate over children and apply recursively
            // @noinspection PhpUndefinedMethodInspection
            foreach ($entity->getChildren() as $child) {
                $this->applyAclChangeset($child, $changeset);
            }
        }

        // Apply ACL modifications to node
        $objectIdentity = $this->oidRetrievalStrategy->getObjectIdentity($entity);

        try {
            // @var $acl MutableAclInterface
            $acl = $this->aclProvider->findAcl($objectIdentity);
        } catch (AclNotFoundException $e) {
            // @var $acl MutableAclInterface
            $acl = $this->aclProvider->createAcl($objectIdentity);
        }

        // Process permissions in changeset
        foreach ($changeset ?? [] as $role => $roleChanges) {
            $index = $this->getObjectAceIndex($acl, $role);
            $mask = 0;
            if (false !== $index) {
                $mask = $this->getMaskAtIndex($acl, $index);
            }
            foreach ($roleChanges as $type => $permissions) {
                $maskChange = new MaskBuilder();
                foreach ($permissions as $permission) {
                    $maskChange->add($permission);
                }
                $mask = match ($type) {
                    self::ADD => $mask | $maskChange->get(),
                    self::DELETE => $mask & ~$maskChange->get(),
                    default => $mask,
                };
            }
            if (false !== $index) {
                $acl->updateObjectAce($index, $mask);
            } else {
                $securityIdentity = new RoleSecurityIdentity($role);
                $acl->insertObjectAce($securityIdentity, $mask);
            }
        }
        $this->aclProvider->updateAcl($acl);
    }

    /**
     * Get current object ACE index for specified role.
     *
     * @param AclInterface $acl The AclInterface
     */
    private function getObjectAceIndex(AclInterface $acl, string $role): int|false
    {
        $objectAces = $acl->getObjectAces();
        // @var $ace AuditableEntryInterface
        foreach ($objectAces as $index => $ace) {
            $securityIdentity = $ace->getSecurityIdentity();
            if ($securityIdentity instanceof RoleSecurityIdentity) {
                if ($securityIdentity->getRole() === $role) {
                    return $index;
                }
            }
        }

        return false;
    }

    /**
     * Get object ACE mask at specified index.
     *
     * @param AclInterface $acl The acl interface
     */
    private function getMaskAtIndex(AclInterface $acl, int $index): int
    {
        $objectAces = $acl->getObjectAces();
        // @var $ace AuditableEntryInterface
        $ace = $objectAces[$index];
        $securityIdentity = $ace->getSecurityIdentity();
        if ($securityIdentity instanceof RoleSecurityIdentity) {
            return $ace->getMask();
        }

        return 0;
    }
}
