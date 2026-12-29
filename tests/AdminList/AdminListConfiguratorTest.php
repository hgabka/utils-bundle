<?php

namespace Hgabka\UtilsBundle\Tests\AdminList;

use Hgabka\UtilsBundle\AdminList\AdminList;
use Hgabka\UtilsBundle\Tests\AdminList\Fixtures\ArrayConfigurator;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @coversNothing
 */
class AdminListConfiguratorTest extends TestCase
{
    public function testTheViewUrlIsBuiltFromAnEntityAndFromARow(): void
    {
        $configurator = new ArrayConfigurator();
        $entity = new class {
            public function getId(): int
            {
                return 7;
            }
        };

        $this->assertSame(7, $configurator->getViewUrlFor($entity)['params']['id']);
        $this->assertSame(9, $configurator->getViewUrlFor(['id' => 9])['params']['id']);
    }

    public function testAFieldCanBeSortableOrNot(): void
    {
        $configurator = new ArrayConfigurator();
        $configurator->buildFields();

        [$title, $weight] = $configurator->getFields();

        $this->assertTrue($title->isSortable());
        $this->assertFalse($weight->isSortable());
    }

    public function testThePagingAndTheOrderHaveTextAndNumberDefaultsBeforeTheRequestIsBound(): void
    {
        $configurator = new ArrayConfigurator();

        $this->assertSame(1, $configurator->getPage());
        $this->assertSame('', $configurator->getOrderBy());
        $this->assertSame('', $configurator->getOrderDirection());
        $this->assertSame(10, $configurator->getPagesize());
    }

    public function testTheAdminListHandsOutTheExportRouteAsAnArray(): void
    {
        $adminList = new AdminList(new ArrayConfigurator());

        $this->assertArrayHasKey('path', $adminList->getExportUrl());
    }

    public function testTheItemsAndTheCountComeFromTheConfigurator(): void
    {
        $adminList = new AdminList(new ArrayConfigurator([new stdClass(), new stdClass()]));

        $this->assertSame(2, $adminList->getCount());
        $this->assertCount(2, $adminList->getItems());
    }
}
