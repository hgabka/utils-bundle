<?php

namespace Hgabka\UtilsBundle\Twig;

use DateTimeInterface;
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
            new TwigFilter('hg_date', static fn (?DateTimeInterface $date): string => DateFormats::format($date)),
            new TwigFilter('hg_datetime', static fn (?DateTimeInterface $date, bool $seconds = false): string => DateFormats::format($date, true, $seconds)),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('hg_moment_format', static fn (bool $time = false): string => DateFormats::momentFormat($time)),
        ];
    }
}
