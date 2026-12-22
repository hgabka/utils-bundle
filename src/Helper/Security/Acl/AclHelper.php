<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl;

use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\QuoteStrategy;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\MaskBuilder;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionDefinition;
use InvalidArgumentException;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQueryInterface;
use Symfony\Component\Security\Acl\Domain\ObjectIdentityRetrievalStrategy;
use Symfony\Component\Security\Acl\Domain\RoleSecurityIdentity;
use Symfony\Component\Security\Acl\Exception\AclAlreadyExistsException;
use Symfony\Component\Security\Acl\Exception\AclNotFoundException;
use Symfony\Component\Security\Acl\Model\MutableAclProviderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

use function constant;

/**
 * AclHelper is a helper class to help setting the permissions when querying using ORM.
 *
 * @see https://gist.github.com/1363377
 */
readonly class AclHelper
{
    private QuoteStrategy $quoteStrategy;

    private PermittedAclIdsSqlBuilder $permittedIdsSql;

    public function __construct(
        private EntityManager $em,
        private TokenStorageInterface $tokenStorage,
        RoleHierarchyInterface $rh,
        protected ObjectIdentityRetrievalStrategy $oiaStrategy,
        protected MutableAclProviderInterface $aclProvider,
        string $publicAccessRole,
    ) {
        $this->quoteStrategy = $em->getConfiguration()->getQuoteStrategy();
        $this->permittedIdsSql = new PermittedAclIdsSqlBuilder($em, $tokenStorage, $rh, $publicAccessRole);
    }

    /**
     * Apply the ACL constraints to the specified query builder, using the permission definition.
     *
     * @throws Exception
     */
    /**
     * @throws Exception
     * @throws InvalidArgumentException
     *
     * @return Query<mixed, mixed>
     */
    public function apply(QueryBuilder $queryBuilder, PermissionDefinition $permissionDef): Query
    {
        $query = $this->cloneQuery($this->prepareQueryBuilder($queryBuilder)->getQuery());
        $this->applyHints($query, $queryBuilder, $permissionDef);

        return $query;
    }

    /**
     * Apply the ACL constraints to the specified proxy query, using the permission definition.
     *
     * @template T of object
     *
     * @param ProxyQueryInterface<T> $query
     *
     * @throws Exception
     * @throws InvalidArgumentException
     *
     * @return ProxyQueryInterface<T>
     */
    public function applyToProxyQuery(ProxyQueryInterface $query, PermissionDefinition $permissionDef): ProxyQueryInterface
    {
        $queryBuilder = $this->prepareQueryBuilder($query->getQueryBuilder());
        $this->applyHints($query, $queryBuilder, $permissionDef);

        return $query;
    }

    /**
     * Returns valid IDs for a specific entity with ACL restrictions for current user applied.
     *
     * @throws InvalidArgumentException
     * @throws Exception
     *
     * @return array<mixed>
     */
    public function getAllowedEntityIds(PermissionDefinition $permissionDef): array
    {
        $rootEntity = $permissionDef->getEntity();
        if (empty($rootEntity)) {
            throw new InvalidArgumentException('You have to provide an entity class name!');
        }

        $rsm = new ResultSetMapping();
        $rsm->addScalarResult('id', 'id');
        $nativeQuery = $this->em->createNativeQuery($this->permittedIdsSql->build($this->getMask($permissionDef), $rootEntity), $rsm);

        return array_map(static fn (array $item) => $item['id'], $nativeQuery->getScalarResult());
    }

    public function getTokenStorage(): ?TokenStorageInterface
    {
        return $this->tokenStorage;
    }

    /**
     * @throws AclAlreadyExistsException
     * @throws AclNotFoundException
     */
    public function updateAcl(object $originalNode, object $nodeNewPage): void
    {
        $originalIdentity = $this->oiaStrategy->getObjectIdentity($originalNode);
        $originalAcl = $this->aclProvider->findAcl($originalIdentity);

        $newIdentity = $this->oiaStrategy->getObjectIdentity($nodeNewPage);
        $newAcl = $this->aclProvider->createAcl($newIdentity);

        foreach ($originalAcl->getObjectAces() as $ace) {
            $securityIdentity = $ace->getSecurityIdentity();
            if ($securityIdentity instanceof RoleSecurityIdentity) {
                $newAcl->insertObjectAce($securityIdentity, $ace->getMask());
            }
        }
        $this->aclProvider->updateAcl($newAcl);
    }

    /**
     * Clone specified query with parameters.
     */
    /**
     * @param Query<mixed, mixed> $query
     *
     * @return Query<mixed, mixed>
     */
    protected function cloneQuery(Query $query): Query
    {
        $aclAppliedQuery = clone $query;
        foreach ($query->getParameters() as $param) {
            $aclAppliedQuery->setParameter($param->getName(), $param->getValue(), $param->getType());
        }

        return $aclAppliedQuery;
    }

    private function prepareQueryBuilder(QueryBuilder $queryBuilder): QueryBuilder
    {
        if (empty($queryBuilder->getDQLPart('where'))) {
            $queryBuilder->where('1 = 1'); // this will help in cases where no where query is specified
        }

        return $queryBuilder;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function getMask(PermissionDefinition $permissionDef): int
    {
        $builder = new MaskBuilder();
        foreach ($permissionDef->getPermissions() as $permission) {
            $builder->add(constant($builder::class . '::MASK_' . strtoupper($permission)));
        }

        return $builder->get();
    }

    /**
     * Sets the ACL hints on a Doctrine query or on a Sonata proxy query (both have setHint()).
     *
     * @param ProxyQueryInterface<object>|Query<mixed, mixed> $query
     *
     * @throws Exception
     * @throws InvalidArgumentException
     */
    private function applyHints(object $query, QueryBuilder $queryBuilder, PermissionDefinition $permissionDef): void
    {
        if (!$query instanceof Query && !method_exists($query, 'setHint')) {
            throw new InvalidArgumentException('The query has to support the query hints');
        }

        $mask = $this->getMask($permissionDef);
        $query->setHint('acl.mask', $mask);
        $query->setHint(Query::HINT_CUSTOM_OUTPUT_WALKER, AclWalker::class);

        $rootEntity = $permissionDef->getEntity();
        $rootAlias = $permissionDef->getAlias();
        // If either alias or entity was not specified - use default from QueryBuilder
        if (empty($rootEntity) || empty($rootAlias)) {
            $rootEntity = $queryBuilder->getRootEntities()[0];
            $rootAlias = $queryBuilder->getRootAliases()[0];
        }
        $query->setHint('acl.root.entity', $rootEntity);
        $query->setHint('acl.extra.query', $this->permittedIdsSql->build($mask, $rootEntity));

        $entityRootTableName = $this->quoteStrategy->getTableName(
            $this->em->getClassMetadata($rootEntity),
            $this->em->getConnection()->getDatabasePlatform(),
        );
        $query->setHint('acl.entityRootTableName', $entityRootTableName);
        $query->setHint('acl.entityRootTableDqlAlias', $rootAlias);
    }
}
