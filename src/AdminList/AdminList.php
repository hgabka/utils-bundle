<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\Configurator\AdminListConfiguratorInterface;
use Hgabka\UtilsBundle\AdminList\Configurator\ExportListConfiguratorInterface;
use Iterator;
use LogicException;
use Pagerfanta\Pagerfanta;
use Symfony\Component\HttpFoundation\Request;

use function count;
use function in_array;

/**
 * AdminList.
 */
class AdminList
{
    protected ?Request $request = null;

    public function __construct(protected AdminListConfiguratorInterface $configurator)
    {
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

    /**
     * @return iterable<mixed> the items of the current page (the pager hands out a Traversable)
     */
    public function getItems(): iterable
    {
        return $this->configurator->getItems();
    }

    /**
     * Return an iterator for all items that matches the current filtering.
     *
     * @throws LogicException
     */
    public function getIterator(): Iterator
    {
        if (!$this->configurator instanceof ExportListConfiguratorInterface) {
            throw new LogicException('The configurator of the list cannot iterate over all the items');
        }

        return $this->configurator->getIterator();
    }

    public function hasSort(?string $columnName = null): bool
    {
        if (null === $columnName) {
            return count($this->configurator->getSortFields()) > 0;
        }

        return in_array($columnName, $this->configurator->getSortFields(), true);
    }

    /**
     * @param mixed $item
     */
    public function canEdit(mixed $item): bool
    {
        return $this->configurator->canEdit($item);
    }

    public function canAdd(): bool
    {
        return $this->configurator->canAdd();
    }

    /**
     * @param mixed $item
     */
    public function canView(mixed $item): bool
    {
        return $this->configurator->canView($item);
    }

    /**
     * @return array<mixed>
     */
    public function getIndexUrl(): array
    {
        return $this->configurator->getIndexUrl();
    }

    /**
     * @return array<mixed>
     */
    public function getPagesizeUrl(): array
    {
        return $this->configurator->getPagesizeUrl();
    }

    /**
     * @param mixed $item
     *
     * @return array<mixed>
     */
    public function getEditUrlFor(mixed $item): array
    {
        return $this->configurator->getEditUrlFor($item);
    }

    /**
     * @param mixed $item
     *
     * @return mixed
     */
    public function getViewUrlFor(mixed $item): mixed
    {
        return $this->configurator->getViewUrlFor($item);
    }

    /**
     * @param mixed $item
     *
     * @return array<mixed>
     */
    public function getDeleteUrlFor(mixed $item): array
    {
        return $this->configurator->getDeleteUrlFor($item);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     */
    public function getAddUrlFor(array $params): array
    {
        return $this->configurator->getAddUrlFor($params);
    }

    /**
     * @param mixed $item
     */
    public function canDelete(mixed $item): bool
    {
        return $this->configurator->canDelete($item);
    }

    public function canExport(): bool
    {
        return $this->configurator->canExport();
    }

    /**
     * @return array<mixed>
     */
    public function getExportUrl(): array
    {
        return $this->configurator->getExportUrl();
    }

    /**
     * @param array<mixed> $object
     *
     * @return mixed
     */
    public function getValue(array|object $object, string $attribute): mixed
    {
        return $this->configurator->getValue($object, $attribute);
    }

    /**
     * @param array<mixed> $object
     */
    public function getStringValue(array|object $object, string $attribute): string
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

    /**
     * @return array<mixed>
     */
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

    /**
     * @return array<mixed>
     */
    public function getListActions(): array
    {
        return $this->configurator->getListActions();
    }

    /**
     * @return array<mixed>
     */
    public function getBulkActions(): array
    {
        return $this->configurator->getBulkActions();
    }

    public function hasBulkActions(): bool
    {
        return $this->configurator->hasBulkActions();
    }

    /**
     * @return Pagerfanta<mixed>
     */
    public function getPagerfanta(): Pagerfanta
    {
        return $this->configurator->getPagerfanta();
    }

    /**
     * Returns pagesize options.
     *
     * @return array<mixed>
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
