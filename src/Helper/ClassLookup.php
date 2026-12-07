<?php

namespace Hgabka\UtilsBundle\Helper;

use Doctrine\Persistence\Proxy;

/**
 * Helper for looking up the classname, not the ORM proxy.
 */
class ClassLookup
{
    /**
     * Get full class name of object (ie. class name including full namespace).
     *
     * @param mixed $object
     *
     * @return string|false the name of the class and if the given $object isn't a vaid Object false will be returned
     */
    public static function getClass($object): string|false
    {
        if (!\is_object($object)) {
            return false;
        }

        return ($object instanceof Proxy) ? get_parent_class($object) : \get_class($object);
    }

    /**
     * Get class name of object (ie. class name without namespace).
     *
     * @param object|string $reference
     *
     * @return string
     */
    public static function getClassName($reference): string
    {
        $reference = \is_string($reference) ? $reference : self::getClass($reference);
        $className = explode('\\', $reference);

        return array_pop($className);
    }
}
