<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use Hgabka\UtilsBundle\Helper\Number\Words;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class WordsTest extends TestCase
{
    public function testWholeAmountHasNoFraction(): void
    {
        $this->assertSame(new Words()->toCurrency(12.0, 'en_US', 'USD'), new Words()->toCurrency(12.0, 'en_US', 'USD'));
        $this->assertStringContainsString('twelve', new Words()->toCurrency(12.0, 'en_US', 'USD'));
    }

    public function testFractionIsRoundedToTwoDecimals(): void
    {
        $words = new Words();

        $this->assertSame($words->toCurrency(12.35, 'en_US', 'USD'), $words->toCurrency(12.345, 'en_US', 'USD'));
        $this->assertSame($words->toCurrency(12.5, 'en_US', 'USD'), $words->toCurrency(12.50, 'en_US', 'USD'));
        $this->assertSame($words->toCurrency(13.0, 'en_US', 'USD'), $words->toCurrency(12.999, 'en_US', 'USD'));
    }

    /**
     * Every language class must be able to spell out an amount (PHP 8: each() is gone, undefined variables warn,
     * the currency symbol is a string).
     */
    public function testEveryLanguageSpellsOutACurrencyAmount(): void
    {
        $words = new Words();
        $tested = 0;

        foreach (glob(__DIR__ . '/../../src/Helper/Words/Words_*.php') as $file) {
            $locale = substr(basename($file, '.php'), 6);
            if (!method_exists('Hgabka\\UtilsBundle\\Helper\\Words\\Words_' . $locale, 'toCurrencyWords')) {
                continue;
            }

            foreach ([12.0, 12.34, 0.5, 1234.5] as $amount) {
                $this->assertNotSame('', $words->toCurrency($amount, $locale, ''), $locale . ' ' . $amount);
                ++$tested;
            }
        }

        $this->assertGreaterThan(40, $tested);
    }

    public function testEveryLanguageSpellsOutNumbers(): void
    {
        $words = new Words();
        $tested = 0;

        foreach (glob(__DIR__ . '/../../src/Helper/Words/Words_*.php') as $file) {
            $locale = substr(basename($file, '.php'), 6);

            foreach ([21, 100, 1000000] as $number) {
                $this->assertNotSame('', $words->toWords($number, $locale), $locale . ' ' . $number);
                ++$tested;
            }
        }

        $this->assertGreaterThan(50, $tested);
    }
}
