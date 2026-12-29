<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use DateTimeImmutable;
use Hgabka\UtilsBundle\Twig\DateFormatExtension;
use Locale;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class DateFormatExtensionTest extends TestCase
{
    public function testADateATextAndNothing(): void
    {
        Locale::setDefault('hu');
        $date = new DateFormatExtension()->getFilters()[0]->getCallable();

        self::assertSame('2026. december 1.', $date(new DateTimeImmutable('2026-12-01')));
        self::assertSame('2026. december 1.', $date('2026-12-01'));
        self::assertSame('', $date(null));
        self::assertSame('', $date(''));
    }
}
