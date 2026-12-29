<?php

namespace Hgabka\UtilsBundle\Tests\AdminList;

use ArrayIterator;
use Hgabka\UtilsBundle\AdminList\AdminList;
use Hgabka\UtilsBundle\AdminList\Configurator\AdminListConfiguratorInterface;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class AdminListItemsTest extends TestCase
{
    public function testTheItemsMayBeATraversableLikeThePagerGivesThem(): void
    {
        $items = new ArrayIterator(['a', 'b']);
        $configurator = $this->createStub(AdminListConfiguratorInterface::class);
        $configurator->method('getItems')->willReturn($items);

        $this->assertSame($items, new AdminList($configurator)->getItems());
    }

    public function testTheItemsMayBeAnArray(): void
    {
        $configurator = $this->createStub(AdminListConfiguratorInterface::class);
        $configurator->method('getItems')->willReturn(['a']);

        $this->assertSame(['a'], new AdminList($configurator)->getItems());
    }
}
