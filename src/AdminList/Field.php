<?php

namespace Hgabka\UtilsBundle\AdminList;

use Exception;
use Symfony\Component\PropertyAccess\Exception\AccessException;
use Symfony\Component\PropertyAccess\Exception\InvalidArgumentException;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Symfony\Component\PropertyAccess\PropertyAccess;

/**
 * Field.
 */
class Field
{
    private ?string $header = null;

    private ?string $name = null;

    private ?bool $sort = null;

    private ?string $template = null;

    /**
     * @param bool $sort Sort or not
     */
    public function __construct(
        string $name,
        string $header,
        bool $sort = false,
        ?string $template = null,
        private ?FieldAlias $alias = null,
    ) {
        $this->name = $name;
        $this->header = $header;
        $this->sort = $sort;
        $this->template = $template;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getHeader(): ?string
    {
        return $this->header;
    }

    public function isSortable(): ?bool
    {
        return $this->sort;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function getAlias(): ?FieldAlias
    {
        return $this->alias;
    }

    public function hasAlias(): bool
    {
        if (null === $this->alias) {
            return false;
        }

        return true;
    }

    /**
     * @param mixed $item
     *
     * @throws AccessException
     * @throws InvalidArgumentException
     * @throws UnexpectedTypeException
     *
     * @return mixed
     */
    public function getAliasObj(mixed $item): mixed
    {
        $relation = $this->alias->getRelation();
        $accessor = PropertyAccess::createPropertyAccessor();

        if ($accessor->isReadable($item, $relation)) {
            $item = $accessor->getValue($item, $relation);
        }

        return $item;
    }

    /**
     * @param mixed $column
     *
     * @throws Exception
     *
     * @return array<mixed>
     */
    public function getColumnName(mixed $column): array|string
    {
        $abbr = $this->alias->getAbbr() . '.';

        if (str_contains($column, $abbr)) {
            $column = str_replace($abbr, '', $column);
        } else {
            throw new Exception(" '" . $abbr . "' can not be found in your column name: '" . $column . "' ");
        }

        return $column;
    }
}
