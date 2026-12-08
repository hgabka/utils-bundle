<?php

namespace Hgabka\UtilsBundle\Choices;

use ArrayIterator;
use IteratorAggregate;
use ReflectionClass;
use Symfony\Component\Form\ChoiceList\ArrayChoiceList;

/**
 * Use the constants as choices.
 */
abstract class ConstantsChoiceList extends ArrayChoiceList implements IteratorAggregate
{
    public function __construct()
    {
        $choices = $this->prefixElements($this->getAllConstants());

        parent::__construct($choices, static function ($v) {
            // return the value or ArrayChoiceList will reindex with numerics
            return $v;
        });
    }

    public static function getI18nPrefix()
    {
        return null;
    }

    /**
     * i18n string.
     */
    public static function getPrefixedChoice(string $choice): string
    {
        return static::getI18nPrefix() . $choice;
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator(array_flip($this->getStructuredValues()));
    }

    protected function getAllConstants(): array
    {
        $refl = new ReflectionClass(static::class);

        return $refl->getConstants();
    }

    protected function prefixElements(array $array, $prefix = null): array
    {
        $prefix = $prefix ?: static::getI18nPrefix();

        if ($prefix) {
            $ret = [];
            foreach ($array as $key => $el) {
                $ret[$el] = $prefix . $el;
            }

            return $ret;
        }

        return array_combine($array, $array);
    }
}
