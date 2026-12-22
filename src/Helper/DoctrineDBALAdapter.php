<?php

namespace Hgabka\UtilsBundle\Helper;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Query\QueryBuilder;
use Pagerfanta\Adapter\AdapterInterface;
use Pagerfanta\Exception\LogicException;

/**
 * DoctrineDBALAdapter.
 *
 * @author Michael Williams <michael@whizdevelopment.com>
 *
 * @api
 */
/**
 * @implements AdapterInterface<mixed>
 */
readonly class DoctrineDBALAdapter implements AdapterInterface
{
    /**
     * @param QueryBuilder $queryBuilder a DBAL query builder (SELECT)
     * @param string       $countField   Primary key for the table in query. Used in count expression. Must include table alias
     * @param bool         $useDistinct  when set to true it'll count the countfield with a distinct in front of it
     *
     * @api
     *
     * @throws Exception
     * @throws LogicException
     */
    public function __construct(
        private QueryBuilder $queryBuilder,
        private string $countField,
        private bool $useDistinct = true,
    ) {
        if (!str_contains($countField, '.')) {
            throw new LogicException('The $countField must contain a table alias in the string.');
        }

        if (!str_starts_with(ltrim($queryBuilder->getSQL()), 'SELECT')) {
            throw new LogicException('Only SELECT queries can be paginated.');
        }
    }

    /**
     * Returns the query builder.
     *
     * @api
     */
    public function getQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder;
    }

    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    public function getNbResults(): int
    {
        $distinctString = $this->useDistinct ? 'DISTINCT ' : '';

        return max(0, (int) (clone $this->queryBuilder)
            ->select('COUNT(' . $distinctString . $this->countField . ') AS total_results')
            ->orderBy($this->countField)
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne());
    }

    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    public function getSlice(int $offset, int $length): iterable
    {
        return (clone $this->queryBuilder)
            ->setMaxResults($length)
            ->setFirstResult($offset)
            ->executeQuery()
            ->fetchAllAssociative();
    }
}
