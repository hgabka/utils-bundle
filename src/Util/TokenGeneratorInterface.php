<?php

namespace Hgabka\UtilsBundle\Util;

interface TokenGeneratorInterface
{
    /**
     * @return string
     */
    public function generateToken(): string;
}
