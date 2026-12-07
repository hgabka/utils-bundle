<?php

namespace Hgabka\UtilsBundle\AdminList;

/**
 * FieldAlias.
 */
class FieldAlias
{
    /**
     * FieldAlias constructor.
     *
     * @param $abbr     string
     * @param $relation string
     */
    public function __construct($abbr, $relation)
    {
        $this->abbr = $abbr;
        $this->relation = $relation;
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
