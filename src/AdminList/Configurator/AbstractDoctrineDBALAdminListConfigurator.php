<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Query\QueryBuilder;
use Hgabka\UtilsBundle\Helper\DoctrineDBALAdapter;
use Iterator;
use Pagerfanta\Exception\LessThan1CurrentPageException;
use Pagerfanta\Exception\LessThan1MaxPerPageException;
use Pagerfanta\Exception\LogicException;
use Pagerfanta\Exception\OutOfRangeCurrentPageException;
use Pagerfanta\Pagerfanta;

/**
 * An abstract admin list configurator that can be used with dbal query builder.
 */
abstract class AbstractDoctrineDBALAdminListConfigurator extends AbstractAdminListConfigurator
{
    protected ?QueryBuilder $queryBuilder = null;

    /** @var null|Pagerfanta<mixed> */
    private ?Pagerfanta $pagerfanta = null;

    private ?string $countField = 'b.id';

    private ?bool $useDistinctCount = true;

    public function __construct(protected Connection $connection)
    {
    }

    /**
     * Return the url to edit the given $item.
     *
     * @param array<mixed> $item
     *
     * @return array<mixed>
     */
    public function getEditUrlFor(mixed $item): array
    {
        $params = ['id' => $item['id']];
        $params = array_merge($params, $this->getExtraParameters());

        return [
            'path' => $this->getPathByConvention($this::SUFFIX_EDIT),
            'params' => $params,
        ];
    }

    /**
     * Get the delete url for the given $item.
     *
     * @param array<string, mixed> $item
     *
     * @return array<mixed>
     */
    public function getDeleteUrlFor(mixed $item): array
    {
        $params = ['id' => $item['id']];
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
     * @throws LogicException
     *
     * @return null|Pagerfanta<mixed>
     */
    public function getPagerfanta(): ?Pagerfanta
    {
        if (null === $this->pagerfanta) {
            $adapter = new DoctrineDBALAdapter(
                $this->getQueryBuilder(),
                $this->getCountField(),
                $this->getUseDistinctCount(),
            );
            $this->pagerfanta = new Pagerfanta($adapter);
            $this->pagerfanta->setMaxPerPage($this->getPagesize());
            $this->pagerfanta->setCurrentPage($this->getPage());
        }

        return $this->pagerfanta;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function adaptQueryBuilder(
        QueryBuilder $queryBuilder,
        // @noinspection PhpUnusedParameterInspection
        array $params = [],
    ): void {
        $queryBuilder->where('1=1');
    }

    /**
     * @throws LessThan1CurrentPageException
     * @throws LessThan1MaxPerPageException
     * @throws OutOfRangeCurrentPageException
     * @throws Exception
     * @throws LogicException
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
     * @throws LogicException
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
     */
    public function getIterator(): Iterator
    {
        yield from $this->getQueryBuilder()->executeQuery()->iterateAssociative();
    }

    public function getQueryBuilder(): ?QueryBuilder
    {
        if (null === $this->queryBuilder) {
            $this->queryBuilder = new QueryBuilder($this->connection);
            $this->adaptQueryBuilder($this->queryBuilder);

            // Apply filters
            $filters = $this->getFilterBuilder()->getCurrentFilters();
            foreach ($filters as $filter) {
                // the filter types of a dbal list work with the query builder
                $type = $filter->getType();
                if (method_exists($type, 'setQueryBuilder')) {
                    $type->setQueryBuilder($this->queryBuilder);
                }
                $filter->apply();
            }

            // Apply sorting
            if (!empty($this->orderBy)) {
                $orderBy = $this->orderBy;
                $this->queryBuilder->orderBy($orderBy, 'DESC' === $this->orderDirection ? 'DESC' : 'ASC');
            }
        }

        return $this->queryBuilder;
    }

    /**
     * Set count field (must include table alias!).
     */
    public function setCountField(?string $countField): self
    {
        $this->countField = $countField;

        return $this;
    }

    /**
     * Get current count field (including table alias).
     */
    public function getCountField(): string
    {
        return $this->countField ?? 'b.id';
    }

    /**
     * When doing the count you can turn the distinct on or off.
     */
    public function setUseDistinctCount(?bool $value): self
    {
        $this->useDistinctCount = $value;

        return $this;
    }

    /**
     * Get current doDistinctCount.
     */
    public function getUseDistinctCount(): bool
    {
        return $this->useDistinctCount ?? true;
    }
}
