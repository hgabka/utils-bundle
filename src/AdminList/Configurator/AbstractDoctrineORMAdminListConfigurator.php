<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Hgabka\UtilsBundle\AdminList\Filter;
use Hgabka\UtilsBundle\AdminList\FilterType\ORM\AbstractORMFilterType;
use Hgabka\UtilsBundle\AdminList\SortableInterface;
use Hgabka\UtilsBundle\Helper\Security\Acl\AclHelper;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionDefinition;
use InvalidArgumentException;
use Iterator;
use Pagerfanta\Doctrine\ORM\QueryAdapter;
use Pagerfanta\Exception\LessThan1CurrentPageException;
use Pagerfanta\Exception\LessThan1MaxPerPageException;
use Pagerfanta\Exception\OutOfRangeCurrentPageException;
use Pagerfanta\Pagerfanta;
use SortDirection;

/**
 * An abstract admin list configurator that can be used with the orm query builder.
 */
abstract class AbstractDoctrineORMAdminListConfigurator extends AbstractAdminListConfigurator
{
    protected ?EntityManager $em = null;

    /** @var null|Query<mixed, mixed> */
    private ?Query $query = null;

    /** @var null|Pagerfanta<mixed> */
    private ?Pagerfanta $pagerfanta = null;

    private ?PermissionDefinition $permissionDef = null;

    /**
     * @param EntityManager $em The entity manager
     */
    public function __construct(EntityManager $em, protected ?AclHelper $aclHelper = null)
    {
        $this->em = $em;
    }

    /**
     * Return the url to edit the given $item.
     *
     * @param object $item
     *
     * @return array<mixed>
     */
    public function getEditUrlFor(mixed $item): array
    {
        $params = ['id' => $this->getItemId($item)];
        $params = array_merge($params, $this->getExtraParameters());

        return [
            'path' => $this->getPathByConvention($this::SUFFIX_EDIT),
            'params' => $params,
        ];
    }

    /**
     * Get the delete url for the given $item.
     *
     * @param object $item
     *
     * @return array<mixed>
     */
    public function getDeleteUrlFor(mixed $item): array
    {
        $params = ['id' => $this->getItemId($item)];
        $params = array_merge($params, $this->getExtraParameters());

        return [
            'path' => $this->getPathByConvention($this::SUFFIX_DELETE),
            'params' => $params,
        ];
    }

    /**
     * @throws LessThan1CurrentPageException
     * @throws LessThan1MaxPerPageException
     * @throws OutOfRangeCurrentPageException
     * @throws Exception
     * @throws InvalidArgumentException
     *
     * @return null|Pagerfanta<mixed>
     */
    public function getPagerfanta(): ?Pagerfanta
    {
        if (null === $this->pagerfanta) {
            $adapter = new QueryAdapter($this->getQuery());
            $this->pagerfanta = new Pagerfanta($adapter);
            $this->pagerfanta->setNormalizeOutOfRangePages(true);
            $this->pagerfanta->setMaxPerPage($this->getPagesize());
            $this->pagerfanta->setCurrentPage($this->getPage());
        }

        return $this->pagerfanta;
    }

    public function adaptQueryBuilder(QueryBuilder $queryBuilder): void
    {
        $queryBuilder->where('1=1');
    }

    /**
     * @throws LessThan1CurrentPageException
     * @throws LessThan1MaxPerPageException
     * @throws OutOfRangeCurrentPageException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function getCount(): int
    {
        return $this->getPagerfanta()->getNbResults();
    }

    /**
     * @throws LessThan1CurrentPageException
     * @throws LessThan1MaxPerPageException
     * @throws OutOfRangeCurrentPageException
     * @throws Exception
     * @throws InvalidArgumentException
     *
     * @return iterable<mixed>
     */
    public function getItems(): iterable
    {
        return $this->getPagerfanta()->getCurrentPageResults();
    }

    /**
     * Return an iterator for all items that matches the current filtering.
     *
     * @throws Exception
     * @throws InvalidArgumentException
     */
    public function getIterator(): Iterator
    {
        yield from $this->getQuery()?->toIterable() ?? [];
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     *
     * @return null|Query<mixed, mixed>
     */
    public function getQuery(): ?Query
    {
        if (null === $this->query) {
            $queryBuilder = $this->getQueryBuilder();
            $this->adaptQueryBuilder($queryBuilder);

            // Apply filters
            $filters = $this->getFilterBuilder()->getCurrentFilters();
            // @var Filter $filter
            foreach ($filters as $filter) {
                $type = $filter->getType();
                if ($type instanceof AbstractORMFilterType) {
                    $type->setQueryBuilder($queryBuilder);
                }
                $filter->apply();
            }

            // Apply sorting
            if (!empty($this->orderBy)) {
                $orderBy = $this->getOrderByColumn();
                $queryBuilder->orderBy($orderBy, 'DESC' === $this->orderDirection ? SortDirection::Descending : SortDirection::Ascending);
            }

            // Apply other changes
            $this->finishQueryBuilder($queryBuilder);

            // Apply ACL restrictions (if applicable)
            if (null !== $this->permissionDef && null !== $this->aclHelper) {
                $this->query = $this->aclHelper->apply($queryBuilder, $this->permissionDef);
            } else {
                $this->query = $queryBuilder->getQuery();
            }
        }

        return $this->query;
    }

    /**
     * Get current permission definition.
     */
    public function getPermissionDefinition(): ?PermissionDefinition
    {
        return $this->permissionDef;
    }

    /**
     * Set permission definition.
     */
    public function setPermissionDefinition(PermissionDefinition $permissionDef): self
    {
        $this->permissionDef = $permissionDef;

        return $this;
    }

    public function setEntityManager(?EntityManager $em): self
    {
        $this->em = $em;

        return $this;
    }

    public function getEntityManager(): EntityManager
    {
        return $this->em;
    }

    /**
     * @return mixed
     */
    protected function getOrderByColumn(): mixed
    {
        $orderBy = $this->orderBy;
        if (!strpos($orderBy, '.')) {
            $orderBy = 'b.' . $orderBy;
        }

        return $orderBy;
    }

    protected function finishQueryBuilder(QueryBuilder $queryBuilder): void
    {
        if ($this instanceof SortableInterface) {
            $queryBuilder->addOrderBy('b.' . $this->getSortableField());
        }
    }

    protected function getQueryBuilder(): QueryBuilder
    {
        /** @var class-string $repositoryName */
        $repositoryName = $this->getRepositoryName();
        $queryBuilder = $this->em
            ->getRepository($repositoryName)
            ->createQueryBuilder('b');

        return $queryBuilder;
    }
}
