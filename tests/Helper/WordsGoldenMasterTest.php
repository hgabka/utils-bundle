<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use Hgabka\UtilsBundle\Helper\Number\Words;
use PHPUnit\Framework\TestCase;
use Throwable;

use const JSON_THROW_ON_ERROR;

/**
 * The language drivers of the number to words conversion are ports of the PEAR Numbers_Words package for many languages.
 * The fixture holds what every driver answered for a set of numbers and amounts, so a type clean up can be checked
 * against the real outputs of all the languages.
 *
 * @coversNothing
 */
class WordsGoldenMasterTest extends TestCase
{
    private const string FIXTURE = __DIR__ . '/Fixtures/words_golden.json';

    /**
     * @return list<int>
     */
    public static function numbers(): array
    {
        $numbers = range(0, 130);
        foreach ([140, 150, 199, 200, 201, 250, 321, 999, 1000, 1001, 1010, 1100, 1234, 2000, 2021, 9999, 10000, 12345, 20000, 100000, 123456, 999999, 1000000, 1000001, 1234567, 10000000, 100000000, 123456789, 1000000000, 1000000001, 2147483647, -1, -21, -1000, -123456] as $number) {
            $numbers[] = $number;
        }

        return $numbers;
    }

    /**
     * @return list<float>
     */
    public static function amounts(): array
    {
        return [0.0, 0.01, 0.5, 1.0, 1.01, 2.0, 12.34, 21.5, 100.0, 1234.56, 1000000.99];
    }

    /**
     * @return list<string>
     */
    public static function locales(): array
    {
        $locales = [];
        foreach (glob(__DIR__ . '/../../src/Helper/Words/Words_*.php') as $file) {
            $locales[] = substr(basename($file, '.php'), 6);
        }
        sort($locales);

        return $locales;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function collect(): array
    {
        $words = new Words();
        $result = [];
        foreach (self::locales() as $locale) {
            $result[$locale] = [];
            foreach (self::numbers() as $number) {
                $result[$locale]['n' . $number] = self::answer(static fn (): string => $words->toWords($number, $locale));
            }
            foreach (self::amounts() as $amount) {
                $result[$locale]['c' . $amount] = self::answer(static fn (): string => $words->toCurrency($amount, $locale));
                $result[$locale]['e' . $amount] = self::answer(static fn (): string => $words->toCurrency($amount, $locale, 'EUR'));
            }
        }

        return $result;
    }

    public function testEveryLanguageSpellsOutTheSameAsBefore(): void
    {
        $expected = json_decode((string) file_get_contents(self::FIXTURE), true, 512, JSON_THROW_ON_ERROR);
        $actual = self::collect();

        $this->assertSame(array_keys($expected), array_keys($actual));
        foreach ($expected as $locale => $answers) {
            $this->assertSame($answers, $actual[$locale], 'The ' . $locale . ' driver answers differently');
        }
    }

    private static function answer(callable $call): string
    {
        // the notices and warnings of the old drivers are not part of the answer
        set_error_handler(static fn (): bool => true);

        try {
            return $call();
        } catch (Throwable $e) {
            return 'EXCEPTION ' . $e::class . ': ' . $e->getMessage();
        } finally {
            restore_error_handler();
        }
    }
}
