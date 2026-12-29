<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Result;
use Hgabka\UtilsBundle\Helper\DoctrineDBALAdapter;
use Pagerfanta\Exception\LogicException;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class DoctrineDBALAdapterTest extends TestCase
{
    public function testTheCountFieldNeedsATableAlias(): void
    {
        $this->expectException(LogicException::class);

        new DoctrineDBALAdapter($this->queryBuilder(), 'id');
    }

    public function testOnlySelectQueriesCanBePaginated(): void
    {
        $this->expectException(LogicException::class);

        new DoctrineDBALAdapter($this->queryBuilder(null, false), 'p.id');
    }

    public function testTheNumberOfResultsIsTheFirstColumnOfTheCountQuery(): void
    {
        $result = $this->createStub(Result::class);
        $result->method('fetchOne')->willReturn('42');

        $this->assertSame(42, new DoctrineDBALAdapter($this->queryBuilder($result), 'p.id')->getNbResults());
    }

    public function testTheSliceIsTheAssociativeRows(): void
    {
        $rows = [['id' => 1], ['id' => 2]];
        $result = $this->createStub(Result::class);
        $result->method('fetchAllAssociative')->willReturn($rows);

        $this->assertSame($rows, new DoctrineDBALAdapter($this->queryBuilder($result), 'p.id')->getSlice(0, 2));
    }

    private function queryBuilder(?Result $result = null, bool $select = true): QueryBuilder
    {
        $qb = $this->createStub(QueryBuilder::class);
        $qb->method('getSQL')->willReturn($select ? 'SELECT p.id FROM person p' : 'DELETE FROM person');
        $qb->method('select')->willReturnSelf();
        $qb->method('orderBy')->willReturnSelf();
        $qb->method('setMaxResults')->willReturnSelf();
        $qb->method('setFirstResult')->willReturnSelf();
        if (null !== $result) {
            $qb->method('executeQuery')->willReturn($result);
        }

        return $qb;
    }
}
