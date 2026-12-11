<?php

namespace Hgabka\UtilsBundle\Helper;

/**
 * Interface SlugifierInterface.
 */
interface SlugifierInterface
{
    /**
     * @param array<mixed> $replace
     */
    public function slugify(?string $text, string $default = 'n-a', array $replace = ["'"], string $delimiter = '-'): string;
}
