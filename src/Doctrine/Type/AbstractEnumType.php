<?php

namespace Hgabka\UtilsBundle\Doctrine\Type;

use BackedEnum;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use LogicException;

abstract class AbstractEnumType extends Type implements EnumTypeInterface
{
    public function getName(): string
    {
        return constant(static::class . '::NAME');
    }

    public function getSQLDeclaration(array $fieldDeclaration, AbstractPlatform $platform): string
    {
        return 'TEXT';
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return null;
    }

    /**
     * @throws LogicException
     */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?BackedEnum
    {
        if (false === enum_exists($this->getEnumClass(), true)) {
            throw new LogicException('This class should be an enum');
        }

        if (null === $value) {
            return null;
        }

        return $this::getEnumClass()::tryFrom($value);
    }
}
