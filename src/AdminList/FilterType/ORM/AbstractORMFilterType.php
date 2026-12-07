<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType\ORM;

use Doctrine\ORM\QueryBuilder;
use Hgabka\UtilsBundle\AdminList\FilterType\AbstractFilterType;

/**
 * The abstract filter used for ORM query builder.
 */
abstract class AbstractORMFilterType extends AbstractFilterType
{
    protected ?QueryBuilder $queryBuilder = null;

    public function setQueryBuilder(QueryBuilder $queryBuilder): void
    {
        $this->queryBuilder = $queryBuilder;
    }
}
