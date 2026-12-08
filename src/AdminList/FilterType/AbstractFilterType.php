<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType;

/**
 * AbstractFilterType.
 *
 * Abstract base class for all admin list filters
 */
abstract class AbstractFilterType implements FilterTypeInterface
{
    protected ?string $columnName = null;

    protected ?string $alias = null;

    /**
     * @param string $columnName The column name
     * @param string $alias      The alias
     */
    public function __construct(?string $columnName, ?string $alias = 'b')
    {
        $this->columnName = $columnName;
        $this->alias = $alias;
    }

    /**
     * Returns empty string if no alias, otherwise make sure the alias has just one '.' after it.
     */
    protected function getAlias(): string
    {
        if (empty($this->alias)) {
            return '';
        }

        if (str_contains($this->alias, '.')) {
            return $this->alias;
        }

        return $this->alias . '.';
    }
}
