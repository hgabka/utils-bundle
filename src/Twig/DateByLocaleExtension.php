<?php

namespace Hgabka\UtilsBundle\Twig;

use IntlDateFormatter as DateFormatter;
use Symfony\Polyfill\Intl\Icu\Exception\MethodArgumentValueNotImplementedException;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * DateByLocaleExtension.
 */
class DateByLocaleExtension extends AbstractExtension
{
    /**
     * Get Twig filters defined in this extension.
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('localeDate', '\Hgabka\UtilsBundle\Twig\DateByLocaleExtension::localeDateFilter'),
        ];
    }

    /**
     * A date formatting filter for Twig, renders the date using the specified parameters.
     *
     * @param mixed  $date    Unix timestamp to format
     * @param string $pattern The pattern to use
     *
     * @throws MethodArgumentValueNotImplementedException
     */
    public static function localeDateFilter(mixed $date, string $locale = 'hu', string $dateType = 'medium', string $timeType = 'none', ?string $pattern = null): string|false
    {
        $values = [
            'none' => DateFormatter::NONE,
            'short' => DateFormatter::SHORT,
            'medium' => DateFormatter::MEDIUM,
            'long' => DateFormatter::LONG,
            'full' => DateFormatter::FULL,
        ];

        if (null === $pattern) {
            $dateFormatter = DateFormatter::create(
                $locale,
                $values[$dateType],
                $values[$timeType],
                'Europe/Brussels'
            );
        } else {
            $dateFormatter = DateFormatter::create(
                $locale,
                $values[$dateType],
                $values[$timeType],
                'Europe/Brussels',
                DateFormatter::GREGORIAN,
                $pattern
            );
        }

        return $dateFormatter->format($date);
    }
}
