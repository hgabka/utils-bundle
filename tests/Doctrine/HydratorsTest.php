<?php

namespace Hgabka\UtilsBundle\Tests\Doctrine;

use Doctrine\Common\EventManager;
use Doctrine\DBAL\Result;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Internal\Hydration\AbstractHydrator;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\UnitOfWork;
use Hgabka\UtilsBundle\Doctrine\Hydrator\ColumnHydrator;
use Hgabka\UtilsBundle\Doctrine\Hydrator\CountHydrator;
use Hgabka\UtilsBundle\Doctrine\Hydrator\IndexedHydrator;
use Hgabka\UtilsBundle\Doctrine\Hydrator\KeyValueHydrator;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class HydratorsTest extends TestCase
{
    public function testTheColumnHydratorReturnsTheFirstColumn(): void
    {
        $result = $this->createStub(Result::class);
        $result->method('fetchFirstColumn')->willReturn([1, 2, 3]);

        $this->assertSame([1, 2, 3], $this->hydrate(ColumnHydrator::class, $result));
    }

    public function testTheCountHydratorReturnsAnInteger(): void
    {
        $result = $this->createStub(Result::class);
        $result->method('fetchOne')->willReturn('42');

        $this->assertSame(42, $this->hydrate(CountHydrator::class, $result));
    }

    public function testTheIndexedHydratorIndexesTheRowsByTheFirstColumn(): void
    {
        $result = $this->createStub(Result::class);
        $result->method('fetchAllAssociativeIndexed')->willReturn([5 => ['name' => 'a'], 6 => ['name' => 'b']]);

        $this->assertSame([5 => ['name' => 'a'], 6 => ['name' => 'b']], $this->hydrate(IndexedHydrator::class, $result));
    }

    public function testTheKeyValueHydratorMapsTheFirstColumnToTheSecond(): void
    {
        $result = $this->createStub(Result::class);
        $result->method('fetchAllKeyValue')->willReturn(['a' => 1, 'b' => 2]);

        $this->assertSame(['a' => 1, 'b' => 2], $this->hydrate(KeyValueHydrator::class, $result));
    }

    private function hydrate(string $hydrator, Result $result): mixed
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getEventManager')->willReturn(new EventManager());
        $em->method('getConfiguration')->willReturn(new Configuration());
        $em->method('getUnitOfWork')->willReturn($this->createStub(UnitOfWork::class));

        /** @var AbstractHydrator $instance */
        $instance = new $hydrator($em);

        return $instance->hydrateAll($result, new ResultSetMapping());
    }
}
