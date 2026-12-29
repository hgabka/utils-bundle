<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use DateTimeImmutable;
use Hgabka\UtilsBundle\Form\Type\DateTimepickerType;
use Hgabka\UtilsBundle\Helper\DateFormats;
use Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;

/**
 * @coversNothing
 */
class DateFormatsTest extends TestCase
{
    public function testTheFormOfTheLanguage(): void
    {
        $date = new DateTimeImmutable('2026-12-01 10:05:07');

        self::assertSame('2026. december 1.', DateFormats::format($date, locale: 'hu'));
        self::assertSame('2026. december 1. 10:05', DateFormats::format($date, true, locale: 'hu'));
        self::assertSame('December 1, 2026 10:05:07', DateFormats::format($date, true, true, 'en'));
        self::assertSame('YYYY. MMMM D. HH:mm', DateFormats::momentFormat(true, locale: 'hu'));
        self::assertSame('', DateFormats::format(null));
    }

    /**
     * @return iterable<array{string, string, string}>
     */
    public static function values(): iterable
    {
        yield ['hu', '2026. március 1.', '2026-03-01 00:00:00'];
        yield ['hu', '2026. december 1. 10:05', '2026-12-01 10:05:00'];
        yield ['hu', '2026. december 1. 10:05:07', '2026-12-01 10:05:07'];
        yield ['en', 'December 1, 2026', '2026-12-01 00:00:00'];
        yield ['hu', '2026-12-01', '2026-12-01 00:00:00'];
        yield ['hu', '2026-12-01 10:05', '2026-12-01 10:05:00'];
    }

    #[DataProvider('values')]
    public function testWhatAFieldSendsIsRead(string $locale, string $value, string $expected): void
    {
        self::assertSame($expected, DateFormats::parse($value, $locale)?->format('Y-m-d H:i:s'));
    }

    public function testAnythingElseIsNotADate(): void
    {
        foreach (['', 'xx', '2026. december 1. tomorrow', '2026-13-45'] as $value) {
            self::assertNull(DateFormats::parse($value, 'hu'), $value);
        }
    }

    public function testTheDateTimePicker(): void
    {
        Locale::setDefault('hu');
        $form = Forms::createFormFactory()->create(DateTimepickerType::class);
        $form->submit('2026. december 1. 10:05:07');

        self::assertSame('2026-12-01 10:05:07', $form->getData()->format('Y-m-d H:i:s'));
        self::assertSame('2026. december 1. 10:05:07', $form->createView()->vars['value']);
        self::assertSame('YYYY. MMMM D. HH:mm:ss', $form->createView()->vars['format']);
    }
}
