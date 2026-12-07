<?php

namespace Hgabka\UtilsBundle\Helper\Cipher;

/**
 * Cipher, this class can be used to encrypt string values to a format which is safe to use in urls.
 */
class UrlSafeCipher extends Cipher
{
    /**
     * Encrypt the given value so that it's unreadable and that it can be used in an url.
     *
     * @param string $value
     *
     * @return string
     */
    public function encrypt($value): string
    {
        return bin2hex(parent::encrypt($value));
    }

    /**
     * Decrypt the given value so that it's readable again.
     *
     * @param string $value
     *
     * @return string
     */
    public function decrypt($value): string|false
    {
        return parent::decrypt($this->hex2bin($value));
    }

    /**
     * Decodes a hexadecimal encoded binary string.
     * PHP version >= 5.4 has a function for this by default.
     *
     * @param string $hexString
     *
     * @return string
     */
    public function hex2bin(string $hexString): string
    {
        $pos = 0;
        $result = '';
        while ($pos < \strlen($hexString)) {
            if (false !== strpos(" \t\n\r", $hexString[$pos])) {
                ++$pos;
            } else {
                $code = hexdec(substr($hexString, $pos, 2));
                $pos = $pos + 2;
                $result .= \chr($code);
            }
        }

        return $result;
    }
}
