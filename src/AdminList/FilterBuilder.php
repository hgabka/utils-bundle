<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\FilterType\FilterTypeInterface;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Request;

use function count;

/**
 * AdminListFilter.
 */
class FilterBuilder
{
    /** @var array<mixed> */
    private array $filterDefinitions = [];

    /**
     * @var Filter[]
     */
    private array $currentFilters = [];

    /**
     * @var array<mixed>
     */
    private mixed $currentParameters = [];

    /**
     * @param FilterTypeInterface  $type    The filter type
     * @param array<string, mixed> $options
     */
    public function add(string $columnName, ?FilterTypeInterface $type = null, ?string $filterName = null, array $options = []): static
    {
        $this->filterDefinitions[$columnName] = [
            'type' => $type,
            'options' => $options,
            'filtername' => $filterName,
        ];

        return $this;
    }

    /**
     * @return null|mixed
     */
    public function get(string $columnName)
    {
        if (isset($this->filterDefinitions[$columnName])) {
            return $this->filterDefinitions[$columnName];
        }

        return null;
    }

    public function remove(string $columnName): static
    {
        if (isset($this->filterDefinitions[$columnName])) {
            unset($this->filterDefinitions[$columnName]);
        }

        return $this;
    }

    public function has(string $columnName): bool
    {
        return isset($this->filterDefinitions[$columnName]);
    }

    /**
     * @return array<mixed>
     */
    public function getFilterDefinitions(): array
    {
        return $this->filterDefinitions;
    }

    /**
     * @param array<mixed> $defaults
     *
     * @throws BadRequestException
     * @throws SessionNotFoundException
     */
    public function bindRequest(Request $request, array $defaults = []): void
    {
        $filterBuilderName = 'filter_' . RequestHelper::get($request, '_route');
        $this->currentParameters = $request->query->all();
        unset($this->currentParameters['pagesize'], $this->currentParameters['folderId']);

        if (0 === count($this->currentParameters)) {
            if (!$request->query->has('filter')) {
                if ($request->getSession()->has($filterBuilderName)) {
                    $savedQuery = $request->getSession()->get($filterBuilderName);
                    $request->query->replace($savedQuery);
                    $this->currentParameters = $savedQuery;
                } elseif (!empty($defaults)) {
                    $request->query->replace($defaults);
                    $this->currentParameters = $defaults;
                }
            }
        } else {
            $request->getSession()->set($filterBuilderName, $this->currentParameters);
        }

        $filterColumnNames = $request->query->all('filter_columnname');
        $uniqueIds = $request->query->all('filter_uniquefilterid');
        $index = 0;
        foreach ($filterColumnNames as $filterColumnName) {
            $uniqueId = $uniqueIds[$index];
            $filter = new Filter($filterColumnName, $this->get($filterColumnName), $uniqueId);
            $this->currentFilters[] = $filter;
            $filter->bindRequest($request);
            ++$index;
        }
    }

    /**
     * @return array<mixed>
     */
    public function getCurrentParameters(): array
    {
        return $this->currentParameters;
    }

    /**
     * @return Filter[]
     */
    public function getCurrentFilters(): array
    {
        return $this->currentFilters;
    }
}
