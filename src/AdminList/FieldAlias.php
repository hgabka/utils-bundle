<?php

namespace Hgabka\UtilsBundle\AdminList;

/**
 * FieldAlias.
 */
readonly class FieldAlias
{
    /**
     * @param string $abbr     the abbreviation of the entity alias in the query
     * @param string $relation the relation (the property of the root entity) the alias belongs to
     */
    public function __construct(private string $abbr, private string $relation)
    {
    }

    public function getAbbr(): string
    {
        return $this->abbr;
    }

    public function getRelation(): string
    {
        return $this->relation;
    }
}
