<?php

namespace Hgabka\UtilsBundle\Helper;

use DateTimeInterface;
use IntlDateFormatter;
use IntlTimeZone;
use Symfony\Polyfill\Intl\Icu\Exception\MethodArgumentValueNotImplementedException;

readonly class Formatter
{
    public function __construct(protected HgabkaUtils $utils)
    {
    }

    /**
     * @param mixed $price
     */
    public function formatPrice(mixed $price, int $decimals = 0, string $decimalSeparator = ',', string $thousandsSeparator = ' ', ?string $withCurrency = null): string
    {
        return $this->formatNumber($price, $decimals, $decimalSeparator, $thousandsSeparator) . ($withCurrency ? ' ' . $withCurrency : '');
    }

    /**
     * @param mixed $number
     */
    public function formatNumber(mixed $number, int $decimals = 0, string $decimalSeparator = ',', string $thousandsSeparator = ' '): string
    {
        return number_format($number, $decimals, $decimalSeparator, $thousandsSeparator);
    }

    public function getSorszamnev(int $szam): string
    {
        $sorszamok = [
            'nulladik',
            'első',
            'második',
            'harmadik',
            'negyedik',
            'ötödik',
            'hatodik',
            'hetedik',
            'nyolcadik',
            'kilencedik',
            'tizedik',
            'tizenegyedik',
            'tizenkettedik',
            'tizenharmadik',
            'tizennegyedik',
            'tizenötödik',
            'tizenhatodik',
            'tizenhetedik',
        ];

        return $sorszamok[$szam] ?? '';
    }

    public function getRag(int $szam): string
    {
        $utso = (int) substr((string) $szam, -1);

        return match ($utso) {
            0, 1, 2, 4, 5, 7, 9 => 'ben',
            default => 'ban',
        };
    }

    public function convertToMetaText(?string $text): string
    {
        return (string) $this->utils->convertToMetaText($text);
    }

    public function shortenText(string $text, int $max = 100, bool $addEllipsis = false): string
    {
        return $this->utils->shortenText($text, $max, $addEllipsis);
    }

    public function truncateToNearestWord(string $text, int $length): string
    {
        return $this->utils->truncateToNearestWord($text, $length);
    }

    public function highlightText(string $text, string $textToHighlight, string $prefix = '<span style="font-weight: bold !important;">', string $postfix = '</span>'): string
    {
        $searchArray = explode(' ', $textToHighlight);
        $searches = [];
        $replacements = [];
        foreach ($searchArray as $search) {
            if (strlen(trim($search))) {
                $searches[] = $search;
                $replacements[] = '![[' . $search . ']]!';
            }
        }

        return strtr(str_ireplace($searches, $replacements, $text), ['![[' => $prefix, ']]!' => $postfix]);
    }

    /**
     * @throws MethodArgumentValueNotImplementedException
     */
    public function formatDate(DateTimeInterface $date, string $dateFormat = 'full', string $timeFormat = 'none', ?string $format = 'yyyy. MMMM d.'): string
    {
        $formatValues = [
            'none' => IntlDateFormatter::NONE,
            'short' => IntlDateFormatter::SHORT,
            'medium' => IntlDateFormatter::MEDIUM,
            'long' => IntlDateFormatter::LONG,
            'full' => IntlDateFormatter::FULL,
        ];

        $formatter = IntlDateFormatter::create(
            null,
            $formatValues[$dateFormat],
            $formatValues[$timeFormat],
            IntlTimeZone::createTimeZone($date->getTimezone()->getName()),
            IntlDateFormatter::GREGORIAN,
            $format
        );

        return (string) $formatter->format($date->getTimestamp());
    }
}
