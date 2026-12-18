<?php

namespace Hgabka\UtilsBundle\Choices;

use ArrayIterator;
use IteratorAggregate;
use ReflectionClass;
use Symfony\Component\Form\ChoiceList\ArrayChoiceList;

/**
 * Use the constants as choices.
 *
 * @implements IteratorAggregate<mixed, mixed>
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

    /**
     * @return mixed
     */
    public static function getI18nPrefix(): mixed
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

    /**
     * @return ArrayIterator<string, int|string>
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator(array_flip($this->getStructuredValues()));
    }

    /**
     * @return array<mixed>
     */
    protected function getAllConstants(): array
    {
        $refl = new ReflectionClass(static::class);

        return $refl->getConstants();
    }

    /**
     * @param array<mixed> $array
     * @param mixed        $prefix
     *
     * @return array<mixed>
     */
    protected function prefixElements(array $array, mixed $prefix = null): array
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
