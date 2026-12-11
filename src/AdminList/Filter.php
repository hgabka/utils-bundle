<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\FilterType\FilterTypeInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Filter.
 */
class Filter
{
    protected ?string $columnName = null;

    protected ?string $uniqueId = null;

    /** @var array<mixed> */
    protected array $data = [];

    /**
     * @param array<mixed> $filterDefinition The filter configuration
     */
    public function __construct(
        string $columnName,
        protected array $filterDefinition,
        string $uniqueId,
    ) {
        $this->columnName = $columnName;

        $this->uniqueId = $uniqueId;
    }

    public function bindRequest(Request $request): void
    {
        // @var FilterTypeInterface $type
        $type = $this->filterDefinition['type'];
        $type->bindRequest($request, $this->data, $this->uniqueId);
    }

    public function getColumnName(): ?string
    {
        return $this->columnName;
    }

    /**
     * @return array<mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    public function getType(): FilterTypeInterface
    {
        return $this->filterDefinition['type'];
    }

    /**
     * @return array<mixed>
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

    public function getUniqueId(): ?string
    {
        return $this->uniqueId;
    }
}
