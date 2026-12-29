<?php

namespace Hgabka\UtilsBundle\Tests\AdminList;

use Hgabka\UtilsBundle\AdminList\ItemAction\SimpleItemAction;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * @coversNothing
 */
class SimpleItemActionTest extends TestCase
{
    public function testTheUrlIsTheRouteTheGeneratorGivesForTheItem(): void
    {
        $action = new SimpleItemAction(
            static fn (object $item): array => ['path' => 'preview', 'params' => ['id' => $item->id]],
            'eye',
            'Preview',
        );

        $this->assertSame(['path' => 'preview', 'params' => ['id' => 7]], $action->getUrlFor((object) ['id' => 7]));
        $this->assertSame('eye', $action->getIconFor(null));
        $this->assertSame('Preview', $action->getLabelFor(null));
    }

    public function testNoRouteWhenTheGeneratorGivesNone(): void
    {
        $action = new SimpleItemAction(static fn (object $item): ?array => null, 'eye', 'Preview');

        $this->assertNull($action->getUrlFor(new stdClass()));
    }
}
