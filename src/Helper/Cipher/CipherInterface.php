<?php

namespace Hgabka\UtilsBundle\Helper\Cipher;

/**
 * Cipher interface, classes which extends this interface will make it possible to encrypt and decrypt string values.
 */
interface CipherInterface
{
    /**
     * Encrypt the given value to an unreadable string.
     */
    public function encrypt(string $value): string;

    /**
     * Decrypt the given value so that it's readable again.
     *
     *
     * @return string
     */
    public function decrypt(string $value): string|false;
}
