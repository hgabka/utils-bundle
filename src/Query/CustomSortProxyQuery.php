<?php

namespace Hgabka\UtilsBundle\Query;

use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\Mapping\MappingException;
use InvalidArgumentException;
use ReflectionException;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQueryInterface as DoctrineProxyQueryInterface;
use Sonata\DoctrineORMAdminBundle\Util\SmartPaginatorFactory;
use SortDirection;

use function call_user_func;
use function in_array;
use function is_array;
use function is_callable;
use function is_string;

/**
 * @implements DoctrineProxyQueryInterface<object>
 */
class CustomSortProxyQuery implements DoctrineProxyQueryInterface
{
    private QueryBuilder $queryBuilder;

    private ?string $sortBy = null;

    /**
     * @var null|array<string, mixed>|callable|string
     */
    private mixed $customSortBy = null;

    private ?string $sortOrder = null;

    private ?int $uniqueParameterId = null;

    /**
     * @var string[]
     */
    private ?array $entityJoinAliases = null;

    /**
     * The map of query hints.
     *
     * @var array<string,mixed>
     */
    private array $hints = [];

    public function __construct(QueryBuilder $queryBuilder)
    {
        $this->queryBuilder = $queryBuilder;
        $this->uniqueParameterId = 0;
        $this->entityJoinAliases = [];
    }

    /**
     * @param mixed[] $args
     *
     * @return mixed
     */
    public function __call(string $name, array $args): mixed
    {
        return $this->queryBuilder->$name(...$args);
    }

    /**
     * @return mixed
     */
    public function __get(string $name): mixed
    {
        return $this->queryBuilder->$name;
    }

    public function __clone(): void
    {
        $this->queryBuilder = clone $this->queryBuilder;
    }

    /**
     * @return Paginator<object>
     */
    public function execute(): Paginator
    {
        return SmartPaginatorFactory::create($this, $this->hints);
    }

    public function setSortBy(array $parentAssociationMappings, array $fieldMapping): ProxyQueryInterface
    {
        $alias = $this->entityJoin($parentAssociationMappings);
        if (is_string($fieldMapping['fieldName'])) {
            $this->sortBy = $alias . '.' . $fieldMapping['fieldName'];
            $this->customSortBy = null;
        } else {
            $this->customSortBy = $fieldMapping['fieldName'];
            $this->sortBy = null;
        }

        return $this;
    }

    /**
     * @throws MappingException
     * @throws ReflectionException
     *
     * @return Query<mixed, mixed>
     */
    public function getDoctrineQuery(): Query
    {
        // always clone the original queryBuilder
        $queryBuilder = clone $this->queryBuilder;

        $rootAlias = current($queryBuilder->getRootAliases());

        if ($this->sortBy || $this->customSortBy) {
            /** @var array<string, mixed>|callable|string $sortBy */
            $sortBy = $this->sortBy ?: $this->customSortBy;

            $priority = is_array($sortBy) && isset($sortBy['priority']) ? $sortBy['priority'] : 'high';
            $orderByDQLPart = $queryBuilder->getDQLPart('orderBy');

            if ('high' === $priority) {
                $queryBuilder->resetDQLPart('orderBy');
            }

            if (is_callable($sortBy)) {
                call_user_func($sortBy, $queryBuilder, $this->getSortOrder(), $rootAlias);
            } elseif (isset($sortBy['field'])) {
                $queryBuilder->addOrderBy($rootAlias . '.' . $sortBy['field'], 'DESC' === strtoupper((string) $this->getSortOrder()) ? SortDirection::Descending : SortDirection::Ascending);
            } elseif (isset($sortBy['callback']) && is_callable($sortBy['callback'])) {
                call_user_func($sortBy['callback'], $queryBuilder, $this->getSortOrder(), $rootAlias);
            } elseif (is_string($sortBy)) {
                if (!str_contains($sortBy, '.')) { // add the current alias
                    $sortBy = $rootAlias . '.' . $sortBy;
                }
                $queryBuilder->addOrderBy($sortBy, 'DESC' === strtoupper((string) $this->getSortOrder()) ? SortDirection::Descending : SortDirection::Ascending);
            }

            if ('high' === $priority) {
                foreach ($orderByDQLPart as $orderBy) {
                    $queryBuilder->addOrderBy($orderBy);
                }
            }
        }

        /* By default, always add a sort on the identifier fields of the first
         * used entity in the query, because RDBMS do not guarantee a
         * particular order when no ORDER BY clause is specified, or when
         * the field used for sorting is not unique.
         */

        /** @var class-string $rootEntity */
        $rootEntity = current($queryBuilder->getRootEntities());
        $identifierFields = $queryBuilder
            ->getEntityManager()
            ->getMetadataFactory()
            ->getMetadataFor($rootEntity)
            ->getIdentifierFieldNames();

        $existingOrders = [];
        /** @var Query\Expr\OrderBy $order */
        foreach ($queryBuilder->getDQLPart('orderBy') as $order) {
            foreach ($order->getParts() as $part) {
                $existingOrders[] = trim(str_replace([Criteria::DESC, Criteria::ASC], '', $part));
            }
        }

        foreach ($identifierFields as $identifierField) {
            $order = $rootAlias . '.' . $identifierField;
            if (!in_array($order, $existingOrders, true)) {
                $queryBuilder->addOrderBy(
                    $order,
                    $this->getSortOrder() // reusing the sort order is the most natural way to go
                );
            }
        }

        return $queryBuilder->getQuery();
    }

    public function getSortBy(): ?string
    {
        return $this->sortBy;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setSortOrder(string $sortOrder): ProxyQueryInterface
    {
        if (!in_array(strtoupper($sortOrder), $validSortOrders = ['ASC', 'DESC'], true)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid sort order, valid values are "%s"', $sortOrder, implode(', ', $validSortOrders)));
        }
        $this->sortOrder = $sortOrder;

        return $this;
    }

    public function getSortOrder(): ?string
    {
        return $this->sortOrder;
    }

    public function getQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder;
    }

    public function setFirstResult(?int $firstResult): ProxyQueryInterface
    {
        $this->queryBuilder->setFirstResult($firstResult);

        return $this;
    }

    public function getFirstResult(): ?int
    {
        return $this->queryBuilder->getFirstResult();
    }

    public function setMaxResults(?int $maxResults): ProxyQueryInterface
    {
        $this->queryBuilder->setMaxResults($maxResults);

        return $this;
    }

    public function getMaxResults(): ?int
    {
        return $this->queryBuilder->getMaxResults();
    }

    public function getUniqueParameterId(): int
    {
        return $this->uniqueParameterId++;
    }

    public function entityJoin(array $associationMappings): string
    {
        $alias = current($this->queryBuilder->getRootAliases());

        $newAlias = 's';

        $joinedEntities = $this->queryBuilder->getDQLPart('join');

        foreach ($associationMappings as $associationMapping) {
            // Do not add left join to already joined entities with custom query
            foreach ($joinedEntities as $joinExprList) {
                foreach ($joinExprList as $joinExpr) {
                    $newAliasTmp = $joinExpr->getAlias();

                    if (sprintf('%s.%s', $alias, $associationMapping['fieldName']) === $joinExpr->getJoin()) {
                        $this->entityJoinAliases[] = $newAliasTmp;
                        $alias = $newAliasTmp;

                        continue 3;
                    }
                }
            }

            $newAlias .= '_' . $associationMapping['fieldName'];
            if (!in_array($newAlias, $this->entityJoinAliases, true)) {
                $this->entityJoinAliases[] = $newAlias;
                $this->queryBuilder->leftJoin(sprintf('%s.%s', $alias, $associationMapping['fieldName']), $newAlias);
            }

            $alias = $newAlias;
        }

        return $alias; // @phpstan-ignore return.type
    }

    /**
     * Sets a {@see Query} hint. If the hint name is not recognized, it is silently ignored.
     *
     * @param string $name  the name of the hint
     * @param mixed  $value the value of the hint
     *
     * @see Query::setHint
     * @see Query::HINT_CUSTOM_OUTPUT_WALKER
     *
     * @return ProxyQueryInterface<object>
     */
    public function setHint(string $name, mixed $value): ProxyQueryInterface
    {
        $this->hints[$name] = $value;

        return $this;
    }
}
