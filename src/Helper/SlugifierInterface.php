<?php

namespace Hgabka\UtilsBundle\Helper;

/**
 * Interface SlugifierInterface.
 */
interface SlugifierInterface
{
    public function slugify($text, $default = 'n-a', $replace = ["'"], $delimiter = '-');
}
