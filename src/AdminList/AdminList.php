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

    public function getConfigurator(): ?AdminListConfiguratorInterface
    {
        return $this->configurator;
    }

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

    public function getCount(): int
    {
        return $this->configurator->getCount();
    }

    public function getItems(): ?array
    {
        return $this->configurator->getItems();
    }

    /**
     * Return an iterator for all items that matches the current filtering.
     */
    public function getIterator(): \Iterator
    {
        return $this->configurator->getIterator();
    }

    public function hasSort(?string $columnName = null): bool
    {
        if (null === $columnName) {
            return \count($this->configurator->getSortFields()) > 0;
        }

        return \in_array($columnName, $this->configurator->getSortFields(), true);
    }

    public function canEdit($item): bool
    {
        return $this->configurator->canEdit($item);
    }

    public function canAdd(): bool
    {
        return $this->configurator->canAdd();
    }

    public function canView($item)
    {
        return $this->configurator->canView($item);
    }

    public function getIndexUrl(): array
    {
        return $this->configurator->getIndexUrl();
    }

    public function getPagesizeUrl(): array
    {
        return $this->configurator->getPagesizeUrl();
    }

    public function getEditUrlFor($item): array
    {
        return $this->configurator->getEditUrlFor($item);
    }

    public function getViewUrlFor($item)
    {
        return $this->configurator->getViewUrlFor($item);
    }

    public function getDeleteUrlFor($item): array
    {
        return $this->configurator->getDeleteUrlFor($item);
    }

    public function getAddUrlFor(array $params): array
    {
        return $this->configurator->getAddUrlFor($params);
    }

    public function canDelete($item): bool
    {
        return $this->configurator->canDelete($item);
    }

    public function canExport(): bool
    {
        return $this->configurator->canExport();
    }

    public function getExportUrl(): string
    {
        return $this->configurator->getExportUrl();
    }

    /**
     * @param array|object $object    The object
     * @param string       $attribute The attribute
     */
    public function getValue($object, string $attribute)
    {
        return $this->configurator->getValue($object, $attribute);
    }

    /**
     * @param array|object $object    The object
     * @param string       $attribute The attribute
     */
    public function getStringValue($object, string $attribute): string
    {
        return $this->configurator->getStringValue($object, $attribute);
    }

    public function getOrderBy(): string
    {
        return $this->configurator->getOrderBy();
    }

    public function getOrderDirection(): string
    {
        return $this->configurator->getOrderDirection();
    }

    public function getItemActions(): array
    {
        return $this->configurator->getItemActions();
    }

    public function hasItemActions(): bool
    {
        return $this->configurator->hasItemActions();
    }

    public function hasListActions(): bool
    {
        return $this->configurator->hasListActions();
    }

    public function getListActions(): array
    {
        return $this->configurator->getListActions();
    }

    public function getBulkActions(): array
    {
        return $this->configurator->getBulkActions();
    }

    public function hasBulkActions(): bool
    {
        return $this->configurator->hasBulkActions();
    }

    public function getPagerfanta(): Pagerfanta
    {
        return $this->configurator->getPagerfanta();
    }

    /**
     * Returns pagesize options.
     */
    public function getPagesizeOptions(): ?array
    {
        return $this->configurator->getPagesizeOptions();
    }

    /**
     * Returns pagesize.
     */
    public function getPagesize(): int
    {
        return $this->configurator->getPagesize();
    }
}
