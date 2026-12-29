<?php

namespace Hgabka\UtilsBundle\Tests\Form;

use Hgabka\UtilsBundle\Form\Type\DatepickerRangeType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;

/**
 * @coversNothing
 */
class DatepickerRangeTypeTest extends TestCase
{
    public function testTheEmptyEndStaysEmpty(): void
    {
        $form = Forms::createFormFactory()->create(DatepickerRangeType::class);
        $form->submit(['start' => '2026-12-01', 'end' => '']);

        self::assertSame('2026-12-01', $form->getData()['start']->format('Y-m-d'));
        self::assertNull($form->getData()['end']);
    }

    public function testAnInvalidDateIsAFormErrorNotAnException(): void
    {
        $form = Forms::createFormFactory()->create(DatepickerRangeType::class);
        $form->submit(['start' => 'not a date', 'end' => '']);

        self::assertFalse($form->get('start')->isSynchronized());
    }
}
