<?php

namespace Hgabka\UtilsBundle\Helper;

use Behat\Transliterator\Transliterator as BehatTransliterator;
use Transliterator;

use function function_exists;

use const LC_ALL;

/**
 * Slugifier is a helper to slugify a certain string.
 *
 * The text is turned into ASCII with ICU (the intl extension): it does not depend on the locales of the server and
 * it also transliterates other scripts (Cyrillic, Greek, Chinese, ...) instead of dropping them. Without the intl
 * extension, it falls back to iconv.
 */
readonly class Slugifier implements SlugifierInterface
{
    /**
     * @param array<mixed> $replace
     */
    public function slugify(?string $text, string $default = '', array $replace = ["'"], string $delimiter = '-'): string
    {
        $text = (string) $text;
        if (!empty($replace)) {
            $text = str_replace($replace, ' ', $text);
        }

        $subst = substr($delimiter, 0, 1);

        $text = strtolower($this->toAscii($text));
        // replace everything but letters and digits by the separator ('_' too)
        $text = preg_replace('~[^a-z0-9]+~', $subst, $text);
        $text = trim((string) $text, $delimiter);

        if ('' === $text) {
            return $default;
        }

        return $text;
    }

    private function toAscii(string $text): string
    {
        $icu = self::icu();
        if (null !== $icu) {
            $ascii = $icu->transliterate($text);
            if (false !== $ascii) {
                return $ascii;
            }
        }

        // Fallback without intl: iconv (it depends on the locale, hence the setlocale) and Behat's transliterator.
        $ascii = false;
        if (function_exists('iconv')) {
            setlocale(LC_ALL, 'hu_HU.utf-8');
            $ascii = @iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        }
        if (false === $ascii || '' === trim($ascii)) {
            $ascii = BehatTransliterator::transliterate($text);
        }

        return $ascii;
    }

    private static function icu(): ?Transliterator
    {
        static $icu = false;

        if (false === $icu) {
            $icu = class_exists(Transliterator::class) ? Transliterator::create('Any-Latin; Latin-ASCII') : null;
        }

        return $icu;
    }
}
