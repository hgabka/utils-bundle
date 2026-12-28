<?php

namespace Hgabka\UtilsBundle\Twig;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Hgabka\UtilsBundle\Helper\DateFormats;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * hg_date, hg_datetime: the dates in the common form; hg_moment_format: the same form for the date picker.
 */
class DateFormatExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('hg_date', static fn (DateTimeInterface|string|int|null $date): string => DateFormats::format(self::toDate($date))),
            new TwigFilter('hg_datetime', static fn (DateTimeInterface|string|int|null $date, bool $seconds = false): string => DateFormats::format(self::toDate($date), true, $seconds)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('hg_moment_format', static fn (bool $time = false): string => DateFormats::momentFormat($time)),
        ];
    }

    /**
     * A text or a timestamp too, as the date filter of Twig accepts them.
     */
    private static function toDate(DateTimeInterface|string|int|null $date): ?DateTimeInterface
    {
        if (null === $date || '' === $date || $date instanceof DateTimeInterface) {
            return '' === $date ? null : $date;
        }

        $result = new DateTimeImmutable(is_numeric($date) ? '@' . $date : $date);

        return $result->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }
}
