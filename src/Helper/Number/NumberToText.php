<?php

namespace Hgabka\UtilsBundle\Helper\Number;

use Exception;

readonly class NumberToText
{
    /**
     * @param mixed $lang
     * @param mixed $num
     *
     * @throws Exception
     */
    public function convert(mixed $num, mixed $lang): string
    {
        $minus = '-' === $num[0];

        if ($minus) {
            $num = substr($num, 1);
        }

        $nw = new Words();

        return $nw->toWords((int) $num, $lang);
    }

    /**
     * @throws Exception
     */
    public function convertEuro(float|int|string $num, string $lang): string
    {
        $num = (string) $num;
        $minus = '-' === $num[0];

        if ($minus) {
            $num = substr($num, 1);
        }

        $num = number_format((float) $num, 2, '.', '');
        $nw = new Words();
        if (!str_contains($num, '.')) {
            return $nw->toWords((int) $num, $lang) . ' Euros';
        }

        $parts = explode('.', $num);

        return $nw->toWords((int) $parts[0], $lang) . ' euros ' . (!empty($parts[1]) && '00' !== $parts[1] ? $nw->toWords((int) $parts[1], $lang) . ' cents' : '');
    }
}
