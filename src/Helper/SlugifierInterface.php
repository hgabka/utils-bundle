<?php

namespace Hgabka\UtilsBundle\Helper;

/**
 * Interface SlugifierInterface.
 */
interface SlugifierInterface
{
    public function slugify(?string $text, string $default = 'n-a', array $replace = ["'"], string $delimiter = '-'): string;
}
