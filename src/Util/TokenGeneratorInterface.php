<?php

namespace Hgabka\UtilsBundle\Util;

interface TokenGeneratorInterface
{
    public function generateToken(): string;
}
