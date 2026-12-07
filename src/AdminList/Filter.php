<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\FilterType\FilterTypeInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Filter.
 */
class Filter
{
    /**
     * @var string
     */
    protected $columnName;

    /**
     * @var array
     */
    protected $filterDefinition;

    /**
     * @var string
     */
    protected $uniqueId;

    /**
     * @var array
     */
    protected $data = [];

    /**
     * @param string $columnName       The column name
     * @param array  $filterDefinition The filter configuration
     * @param string $uniqueId         The unique id
     */
    public function __construct($columnName, array $filterDefinition, $uniqueId)
    {
        $this->columnName = $columnName;
        $this->filterDefinition = $filterDefinition;
        $this->uniqueId = $uniqueId;
    }

    public function bindRequest(Request $request): void
    {
        // @var FilterTypeInterface $type
        $type = $this->filterDefinition['type'];
        $type->bindRequest($request, $this->data, $this->uniqueId);
    }

    /**
     * @return string|null
     */
    public function getColumnName(): ?string
    {
        return $this->columnName;
    }

    /**
     * @return array
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * @return FilterTypeInterface
     */
    public function getType(): FilterTypeInterface
    {
        return $this->filterDefinition['type'];
    }

    /**
     * @return array
     */
    public function getOptions(): array
    {
        return $this->filterDefinition['options'];
    }

    /**
     * Apply the filter.
     */
    public function apply(): void
    {
        $this->getType()->apply($this->getData(), $this->getUniqueId());
    }

    /**
     * @return string|null
     */
    public function getUniqueId(): ?string
    {
        return $this->uniqueId;
    }
}
