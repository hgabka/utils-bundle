<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\Configurator\AdminListConfiguratorInterface;
use Pagerfanta\Pagerfanta;
use Symfony\Component\HttpFoundation\Request;

/**
 * AdminList.
 */
class AdminList
{
    /**
     * @var Request
     */
    protected $request;

    /**
     * @var AdminListConfiguratorInterface
     */
    protected $configurator;

    /**
     * @param AdminListConfiguratorInterface $configurator The configurator
     */
    public function __construct(AdminListConfiguratorInterface $configurator)
    {
        $this->configurator = $configurator;
        $this->configurator->buildFilters();
        $this->configurator->buildFields();
        $this->configurator->buildItemActions();
        $this->configurator->buildListActions();
    }

    /**
     * @return null|AdminListConfiguratorInterface
     */
    public function getConfigurator(): ?AdminListConfiguratorInterface
    {
        return $this->configurator;
    }

    /**
     * @return FilterBuilder
     */
    public function getFilterBuilder(): FilterBuilder
    {
        return $this->configurator->getFilterBuilder();
    }

    public function bindRequest(Request $request): void
    {
        $this->configurator->bindRequest($request);
    }

    /**
     * @return Field[]
     */
    public function getColumns(): array
    {
        return $this->configurator->getFields();
    }

    /**
     * @return Field[]
     */
    public function getExportColumns(): array
    {
        return $this->configurator->getExportFields();
    }

    /**
     * @return int
     */
    public function getCount(): int
    {
        return $this->configurator->getCount();
    }

    /**
     * @return null|array
     */
    public function getItems(): ?array
    {
        return $this->configurator->getItems();
    }

    /**
     * Return an iterator for all items that matches the current filtering.
     *
     * @return \Iterator
     */
    public function getIterator(): \Iterator
    {
        return $this->configurator->getIterator();
    }

    /**
     * @param string $columnName
     *
     * @return bool
     */
    public function hasSort(?string $columnName = null): bool
    {
        if (null === $columnName) {
            return \count($this->configurator->getSortFields()) > 0;
        }

        return \in_array($columnName, $this->configurator->getSortFields(), true);
    }

    /**
     * @param mixed $item
     *
     * @return bool
     */
    public function canEdit($item): bool
    {
        return $this->configurator->canEdit($item);
    }

    /**
     * @return bool
     */
    public function canAdd(): bool
    {
        return $this->configurator->canAdd();
    }

    public function canView($item)
    {
        return $this->configurator->canView($item);
    }

    /**
     * @return array
     */
    public function getIndexUrl(): array
    {
        return $this->configurator->getIndexUrl();
    }

    /**
     * @return array
     */
    public function getPagesizeUrl(): array
    {
        return $this->configurator->getPagesizeUrl();
    }

    /**
     * @param mixed $item
     *
     * @return array
     */
    public function getEditUrlFor($item): array
    {
        return $this->configurator->getEditUrlFor($item);
    }

    public function getViewUrlFor($item)
    {
        return $this->configurator->getViewUrlFor($item);
    }

    /**
     * @param mixed $item
     *
     * @return array
     */
    public function getDeleteUrlFor($item): array
    {
        return $this->configurator->getDeleteUrlFor($item);
    }

    /**
     * @return array
     */
    public function getAddUrlFor(array $params): array
    {
        return $this->configurator->getAddUrlFor($params);
    }

    /**
     * @param mixed $item
     *
     * @return bool
     */
    public function canDelete($item): bool
    {
        return $this->configurator->canDelete($item);
    }

    /**
     * @return bool
     */
    public function canExport(): bool
    {
        return $this->configurator->canExport();
    }

    /**
     * @return string
     */
    public function getExportUrl(): string
    {
        return $this->configurator->getExportUrl();
    }

    /**
     * @param array|object $object    The object
     * @param string       $attribute The attribute
     *
     * @return mixed
     */
    public function getValue($object, string $attribute)
    {
        return $this->configurator->getValue($object, $attribute);
    }

    /**
     * @param array|object $object    The object
     * @param string       $attribute The attribute
     *
     * @return string
     */
    public function getStringValue($object, string $attribute): string
    {
        return $this->configurator->getStringValue($object, $attribute);
    }

    /**
     * @return string
     */
    public function getOrderBy(): string
    {
        return $this->configurator->getOrderBy();
    }

    /**
     * @return string
     */
    public function getOrderDirection(): string
    {
        return $this->configurator->getOrderDirection();
    }

    /**
     * @return array
     */
    public function getItemActions(): array
    {
        return $this->configurator->getItemActions();
    }

    /**
     * @return bool
     */
    public function hasItemActions(): bool
    {
        return $this->configurator->hasItemActions();
    }

    /**
     * @return bool
     */
    public function hasListActions(): bool
    {
        return $this->configurator->hasListActions();
    }

    /**
     * @return array
     */
    public function getListActions(): array
    {
        return $this->configurator->getListActions();
    }

    /**
     * @return array
     */
    public function getBulkActions(): array
    {
        return $this->configurator->getBulkActions();
    }

    /**
     * @return bool
     */
    public function hasBulkActions(): bool
    {
        return $this->configurator->hasBulkActions();
    }

    /**
     * @return Pagerfanta
     */
    public function getPagerfanta(): Pagerfanta
    {
        return $this->configurator->getPagerfanta();
    }

    /**
     * Returns pagesize options.
     *
     * @return null|array
     */
    public function getPagesizeOptions(): ?array
    {
        return $this->configurator->getPagesizeOptions();
    }

    /**
     * Returns pagesize.
     *
     * @return int
     */
    public function getPagesize(): int
    {
        return $this->configurator->getPagesize();
    }
}
