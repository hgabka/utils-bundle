<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\MappingException;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\MaskBuilder;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionDefinition;
use InvalidArgumentException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

use function constant;

/**
 * AclHelper is a helper class to help setting the permissions when querying using native queries.
 *
 * @see https://gist.github.com/1363377
 */
readonly class AclNativeHelper
{
    private PermittedAclIdsSqlBuilder $permittedIdsSql;

    public function __construct(
        private EntityManager $em,
        private TokenStorageInterface $tokenStorage,
        RoleHierarchyInterface $rh,
        string $publicAccessRole,
    ) {
        $this->permittedIdsSql = new PermittedAclIdsSqlBuilder($em, $tokenStorage, $rh, $publicAccessRole);
    }

    /**
     * Apply the ACL constraints to the specified query builder, using the permission definition.
     *
     * @throws Exception
     * @throws MappingException
     * @throws InvalidArgumentException
     */
    public function apply(QueryBuilder $queryBuilder, PermissionDefinition $permissionDef): QueryBuilder
    {
        $rootEntity = $permissionDef->getEntity();
        $linkAlias = $permissionDef->getAlias();
        if (null === $rootEntity) {
            throw new InvalidArgumentException('You have to provide an entity class name!');
        }
        // Only tables with a single ID PK are currently supported
        $linkField = $this->em->getClassMetadata($rootEntity)->getSingleIdentifierColumnName();

        $builder = new MaskBuilder();
        foreach ($permissionDef->getPermissions() as $permission) {
            $builder->add(constant($builder::class . '::MASK_' . strtoupper($permission)));
        }

        $joinTableQuery = $this->permittedIdsSql->build($builder->get(), $rootEntity);

        return $queryBuilder->join($linkAlias, '(' . $joinTableQuery . ')', 'perms_', 'perms_.id = ' . $linkAlias . '.' . $linkField);
    }

    public function getTokenStorage(): ?TokenStorageInterface
    {
        return $this->tokenStorage;
    }
}
