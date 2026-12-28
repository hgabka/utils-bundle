<?php

namespace Hgabka\UtilsBundle\Helper;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use IntlDateFormatter;
use Locale;

use function strlen;

/**
 * The one form of the dates: the long date of the language (2026. december 1.), with the time after it
 * (2026. december 1. 10:05). The same is shown in the lists, offered by the date pickers and read back from them.
 */
final class DateFormats
{
    /**
     * The pattern in the language of ICU.
     */
    public static function pattern(bool $time = false, bool $seconds = false, ?string $locale = null): string
    {
        $pattern = (string) new IntlDateFormatter($locale ?? Locale::getDefault(), IntlDateFormatter::LONG, IntlDateFormatter::NONE)->getPattern();

        return $time ? $pattern . ($seconds ? ' HH:mm:ss' : ' HH:mm') : $pattern;
    }

    /**
     * The pattern for moment.js, which the date picker of the bundle uses.
     */
    public static function momentFormat(bool $time = false, bool $seconds = false, ?string $locale = null): string
    {
        return (string) preg_replace_callback(
            "/'([^']*)'|y+|M+|L+|d+/",
            static fn (array $match): string => match ($match[0][0]) {
                "'" => '[' . ($match[1] ?? '') . ']',
                'y' => 2 === strlen($match[0]) ? 'YY' : 'YYYY',
                'M', 'L' => str_repeat('M', strlen($match[0])),
                default => str_repeat('D', strlen($match[0])),
            },
            self::pattern($time, $seconds, $locale)
        );
    }

    public static function format(?DateTimeInterface $date, bool $time = false, bool $seconds = false, ?string $locale = null): string
    {
        if (null === $date) {
            return '';
        }

        return (string) self::formatter(self::pattern($time, $seconds, $locale), $date->getTimezone()->getName(), $locale)->format($date);
    }

    /**
     * Reads what a date field has sent: the form of the language, or the ISO form (old links, scripts).
     * Null if it is neither.
     */
    public static function parse(string $value, ?string $locale = null): ?DateTimeImmutable
    {
        $value = trim($value);
        if ('' === $value) {
            return null;
        }

        if (1 === preg_match('/^\d{4}-\d\d-\d\d([ T]\d\d:\d\d(:\d\d)?)?$/', $value)) {
            try {
                return new DateTimeImmutable($value);
            } catch (Exception) {
                return null;
            }
        }

        $timezone = date_default_timezone_get();
        // the longer patterns first: the shorter ones would leave the time unread
        foreach ([[true, true], [true, false], [false, false]] as [$time, $seconds]) {
            $position = 0;
            $formatter = self::formatter(self::pattern($time, $seconds, $locale), $timezone, $locale);
            $formatter->setLenient(false);
            $timestamp = $formatter->parse($value, $position);
            // the position counts UTF-16 units, as ICU does
            if (false !== $timestamp && $position >= strlen((string) mb_convert_encoding($value, 'UTF-16LE', 'UTF-8')) / 2) {
                return new DateTimeImmutable()->setTimestamp((int) $timestamp);
            }
        }

        return null;
    }

    /**
     * The same as parse(), for the places which work with a mutable date.
     */
    public static function parseMutable(string $value, ?string $locale = null): ?DateTime
    {
        $date = self::parse($value, $locale);

        return null === $date ? null : DateTime::createFromImmutable($date);
    }

    private static function formatter(string $pattern, string $timezone, ?string $locale): IntlDateFormatter
    {
        // an offset is "+02:00" in PHP and "GMT+02:00" in ICU
        if (1 === preg_match('/^[+-]\d\d:\d\d$/', $timezone)) {
            $timezone = 'GMT' . $timezone;
        }

        return new IntlDateFormatter($locale ?? Locale::getDefault(), IntlDateFormatter::NONE, IntlDateFormatter::NONE, $timezone, null, $pattern);
    }
}
