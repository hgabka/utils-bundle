<?php

namespace Hgabka\UtilsBundle\Tests\Helper\FormWidgets;

use Doctrine\ORM\EntityManager;
use Hgabka\UtilsBundle\Helper\FormWidgets\FormWidget;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class FormWidgetTest extends TestCase
{
    public function testAChildNotCallingTheParentConstructorHasNoSubForms(): void
    {
        // like PermissionsFormWidget of hgabka/node-bundle
        $widget = new class extends FormWidget {
            public function __construct()
            {
            }
        };

        $em = $this->createMock(EntityManager::class);
        $em->expects($this->never())->method('persist');
        $widget->persist($em);

        self::assertSame([], $widget->getTypes());
        self::assertSame([], $widget->getData());
        self::assertSame([], $widget->getOptions());
    }
}
