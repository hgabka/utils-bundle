<?php

namespace Hgabka\UtilsBundle\Util;

use Random\RandomException;

readonly class TokenGenerator implements TokenGeneratorInterface
{
    /**
     * {@inheritdoc}
     *
     * @throws RandomException
     */
    public function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
