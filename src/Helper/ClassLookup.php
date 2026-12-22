<?php

namespace Hgabka\UtilsBundle\Helper;

use Doctrine\Persistence\Proxy;

use function is_string;

/**
 * Helper for looking up the classname, not the ORM proxy.
 */
readonly class ClassLookup
{
    /**
     * Get full class name of object (ie. class name including full namespace), the real class for ORM proxies.
     */
    public static function getClass(object $object): string
    {
        return ($object instanceof Proxy) ? (string) get_parent_class($object) : $object::class;
    }

    /**
     * Get class name of object (ie. class name without namespace).
     */
    public static function getClassName(object|string $reference): string
    {
        $reference = is_string($reference) ? $reference : self::getClass($reference);
        $className = explode('\\', $reference);

        return array_pop($className);
    }
}
