<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl\Permission;

use Exception;
use InvalidArgumentException;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Security\Acl\Permission\AbstractMaskBuilder;

use function constant;
use function defined;
use function is_int;
use function is_string;
use function strlen;

use const STR_PAD_LEFT;

/**
 * This class allows you to build cumulative permissions easily, or convert
 * masks to a human-readable format.
 *
 * @see Symfony\Component\Security\Acl\Permission\MaskBuilder
 */
class MaskBuilder extends AbstractMaskBuilder
{
    public const int MASK_VIEW = 1;          // 1 << 0
    public const int MASK_EDIT = 4;          // 1 << 2
    public const int MASK_DELETE = 8;          // 1 << 3
    public const int MASK_PUBLISH = 16;         // 1 << 4
    public const int MASK_UNPUBLISH = 32;         // 1 << 5
    public const int MASK_IDDQD = 1073741823; // 1 << 0 | 1 << 1 | ... | 1 << 30

    public const string CODE_VIEW = 'V';
    public const string CODE_EDIT = 'E';
    public const string CODE_DELETE = 'D';
    public const string CODE_PUBLISH = 'P';
    public const string CODE_UNPUBLISH = 'U';

    public const string ALL_OFF = '................................';
    public const string OFF = '.';
    public const string ON = '*';

    /**
     * Returns a human-readable representation of the permission.
     */
    public function getPattern(): string
    {
        $pattern = self::ALL_OFF;
        $length = strlen($pattern);
        $bitmask = str_pad(decbin($this->mask), $length, '0', STR_PAD_LEFT);

        for ($i = $length - 1; $i >= 0; --$i) {
            if ('1' === $bitmask[$i]) {
                try {
                    $pattern[$i] = self::getCode(1 << ($length - $i - 1));
                } catch (Exception $notPredefined) {
                    $pattern[$i] = self::ON;
                }
            }
        }

        return $pattern;
    }

    /**
     * Returns the code for the passed mask.
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     *
     * @return string
     */
    public static function getCode(?int $mask): mixed
    {
        if (!is_int($mask)) {
            throw new InvalidArgumentException('$mask must be an integer.');
        }

        $reflection = new ReflectionClass(static::class);
        foreach ($reflection->getConstants() as $name => $cMask) {
            if (!str_starts_with($name, 'MASK_')) {
                continue;
            }

            if ($mask === $cMask) {
                if (!defined($cName = 'static::CODE_' . substr($name, 5))) {
                    throw new RuntimeException('There was no code defined for this mask.');
                }

                return constant($cName);
            }
        }

        throw new InvalidArgumentException(sprintf('The mask "%d" is not supported.', $mask));
    }

    /**
     * Checks if a specific permission or mask value is set in the current mask.
     *
     * @throws InvalidArgumentException
     */
    public function has(int|string $mask): bool
    {
        if (is_string($mask) && defined($name = 'static::MASK_' . strtoupper($mask))) {
            $mask = constant($name);
        } elseif (!is_int($mask)) {
            throw new InvalidArgumentException('$mask must be an integer.');
        }

        return 0 !== ($this->mask & $mask);
    }

    /**
     * Returns the mask for the passed code.
     *
     * @param mixed $code
     *
     * @throws InvalidArgumentException
     */
    public function resolveMask(mixed $code): int
    {
        if (is_string($code)) {
            if (!defined($name = sprintf('static::MASK_%s', strtoupper($code)))) {
                throw new InvalidArgumentException(sprintf('The code "%s" is not supported', $code));
            }

            return constant($name);
        }

        if (!is_int($code)) {
            throw new InvalidArgumentException('$code must be an integer.');
        }

        return $code;
    }
}
