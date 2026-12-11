<?php

namespace Hgabka\UtilsBundle\Helper\Number;

use Exception;

use function in_array;
use function strlen;

/**
 * @method string _toWords(int $num, array<string, mixed> $options = [])                       implemented by the language drivers
 * @method string toCurrencyWords(string $intCurr, int $decimal, null|string $fraction = null) implemented by the language drivers
 */
class Words
{
    /**
     * Default Locale name.
     */
    protected string $locale = 'en_US';

    /**
     * Converts a number to its word representation.
     *
     * @param int                  $num     An integer between -infinity and infinity inclusive :)
     *                                      that should be converted to a words representation
     * @param string               $locale  Language name abbreviation. Optional. Defaults to
     *                                      current loaded driver or en_US if any.
     * @param array<string, mixed> $options Specific driver options
     *
     * @throws Exception when the language class does not exist or cannot spell out numbers
     *
     * @return string The corresponding word representation
     */
    public function toWords(int $num, string $locale = '', array $options = []): string
    {
        if (empty($locale)) {
            $locale = $this->locale;
        }

        $classname = "Hgabka\\UtilsBundle\\Helper\\Words\\Words_{$locale}";

        if (!class_exists($classname)) {
            $this->raiseError("Unable to include the Numbers/Words/lang.{$locale}.php file");
        }

        $methods = get_class_methods($classname);

        if (!in_array('_toWords', $methods, true) && !in_array('_towords', $methods, true)) {
            $this->raiseError("Unable to find _toWords method in '$classname' class");
        }

        // a language driver spells out the number itself, the parent class asks the driver of the language
        /** @var Words $driver */
        $driver = static::class === $classname ? $this : new $classname();

        return trim(empty($options) ? $driver->_toWords($num) : $driver->_toWords($num, $options));
    }

    /**
     * Converts a currency value to word representation (1.02 => one dollar two cents)
     * If the number has not any fraction part, the "cents" number is omitted.
     *
     * @param float  $num      A float/integer/string number representing currency value
     * @param string $locale   Language name abbreviation. Optional. Defaults to en_US.
     * @param string $int_curr International currency symbol
     *                         as defined by the ISO 4217 standard (three characters).
     *                         E.g. 'EUR', 'USD', 'PLN'. Optional.
     *                         Defaults to $def_currency defined in the language class.
     *
     * @throws Exception when the language class does not exist or cannot spell out currencies
     *
     * @return string The corresponding word representation
     */
    public function toCurrency(float $num, string $locale = 'en_US', string $int_curr = ''): string
    {
        $classname = "Hgabka\\UtilsBundle\\Helper\\Words\\Words_{$locale}";

        if (!class_exists($classname)) {
            $this->raiseError("Unable to include the Numbers/Words/lang.{$locale}.php file");
        }

        $methods = get_class_methods($classname);

        if (!in_array('toCurrencyWords', $methods, true) && !in_array('tocurrencywords', $methods, true)) {
            $this->raiseError("Unable to find toCurrencyWords method in '$classname' class");
        }

        /** @var Words $obj */
        $obj = new $classname();

        // the amount has at most two decimals from here on (rounded half away from zero)
        $amount = (string) round($num, 2);

        if (!str_contains($amount, '.')) {
            return trim($obj->toCurrencyWords($int_curr, (int) $amount));
        }

        $currency = explode('.', $amount, 2);

        if (1 === strlen($currency[1])) {
            // add leading zero
            $currency[1] .= '0';
        }

        return trim($obj->toCurrencyWords($int_curr, (int) $currency[0], $currency[1]));
    }

    /**
     * @throws Exception
     */
    public function raiseError(string $msg): never
    {
        throw new Exception($msg);
    }
}
