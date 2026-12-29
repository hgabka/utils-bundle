<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use Hgabka\UtilsBundle\Helper\Menu\MenuAdaptorInterface;
use Hgabka\UtilsBundle\Helper\Menu\MenuBuilder;
use Hgabka\UtilsBundle\Helper\Menu\MenuItem;
use Hgabka\UtilsBundle\Helper\Menu\TopMenuItem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @coversNothing
 */
class MenuBuilderTest extends TestCase
{
    public function testTheAdaptorsAreAskedByPriorityAndTheTopChildrenAreCached(): void
    {
        $calls = [];
        $builder = $this->builder();
        $builder->addAdaptMenu($this->adaptor('low', $calls), 1);
        $builder->addAdaptMenu($this->adaptor('high', $calls), 10);

        $this->assertCount(2, $builder->getTopChildren());
        $this->assertCount(2, $builder->getTopChildren());
        $this->assertSame(['high:top', 'low:top'], $calls);
    }

    public function testAnAdaptorAddedLaterIsTakenIntoAccount(): void
    {
        $calls = [];
        $builder = $this->builder();
        $builder->addAdaptMenu($this->adaptor('a', $calls), 0);
        $builder->getChildren(new TopMenuItem($builder));
        $builder->addAdaptMenu($this->adaptor('b', $calls), 5);
        $builder->getChildren(new TopMenuItem($builder));

        $this->assertSame(['a:child', 'b:child', 'a:child'], $calls);
    }

    public function testWithoutAdaptorsThereIsNoMenu(): void
    {
        $builder = $this->builder();

        $this->assertSame([], $builder->getTopChildren());
        $this->assertNull($builder->getCurrent());
        $this->assertSame([], $builder->getBreadCrumb());
    }

    private function builder(): MenuBuilder
    {
        $container = new Container();
        $stack = new RequestStack();
        $stack->push(new Request());
        $container->set('request_stack', $stack);

        return new MenuBuilder($container);
    }

    private function adaptor(string $name, array &$calls): MenuAdaptorInterface
    {
        return new class($name, $calls) implements MenuAdaptorInterface {
            public function __construct(private string $name, private array &$calls)
            {
            }

            public function adaptChildren(MenuBuilder $menu, array &$children, ?MenuItem $parent = null, ?Request $request = null): void
            {
                $this->calls[] = $this->name . ':' . ($parent ? 'child' : 'top');
                if (null === $parent) {
                    $children[] = new TopMenuItem($menu);
                }
            }
        };
    }
}
