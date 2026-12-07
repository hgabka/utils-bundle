<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

use InvalidArgumentException;
use Hgabka\UtilsBundle\AdminList\BulkAction\BulkActionInterface;
use Hgabka\UtilsBundle\AdminList\Field;
use Hgabka\UtilsBundle\AdminList\FilterBuilder;
use Hgabka\UtilsBundle\AdminList\ItemAction\ItemActionInterface;
use Hgabka\UtilsBundle\AdminList\ListAction\ListActionInterface;
use Pagerfanta\Pagerfanta;
use Symfony\Component\HttpFoundation\Request;

/**
 * Implement this interface to create your own admin list.
 */
interface AdminListConfiguratorInterface
{
    /**
     * Configure the visible columns.
     */
    public function buildFields(): void;

    /**
     * Configure the fields you can filter on.
     */
    public function buildFilters(): void;

    /**
     * Configure the actions for each item.
     */
    public function buildItemActions(): void;

    /**
     * Configure the actions that can be executed on the whole list.
     */
    public function buildListActions(): void;

    /**
     * Return the url to edit the given $item.
     *
     * @param array|object $item
     *
     * @return array
     */
    public function getEditUrlFor($item): array;

    /**
     * Configure the types of items you can add.
     *
     * @return array
     */
    public function getAddUrlFor(array $params = []): array;

    /**
     * Get the delete url for the given $item.
     *
     * @param array|object $item
     *
     * @return array
     */
    public function getDeleteUrlFor($item): array;

    /**
     * Return the url to list all the items.
     *
     * @return array
     */
    public function getIndexUrl(): array;

    /**
     * Get the url to export the listed items.
     *
     * @return string
     */
    public function getExportUrl(): array;

    /**
     * @param object $entity
     *
     * @throws InvalidArgumentException
     *
     * @return string FQCN of form type
     */
    public function getAdminType($entity);

    /**
     * @param array|object $item
     *
     * @return bool
     */
    public function canEdit($item): bool;

    public function canView($item): bool;

    /**
     * Configure if it's possible to delete the given $item.
     *
     * @param array|object $item
     *
     * @return bool
     */
    public function canDelete($item): bool;

    /**
     * Configure if it's possible to add new items.
     *
     * @return bool
     */
    public function canAdd(): bool;

    /**
     * Configure if it's possible to add new items.
     *
     * @return bool
     */
    public function canExport(): bool;

    /**
     * @return array
     */
    public function getSortFields(): array;

    /**
     * @return Field[]
     */
    public function getFields(): array;

    /**
     * @return Field[]
     */
    public function getExportFields(): array;

    /**
     * @return bool
     */
    public function hasItemActions(): bool;

    /**
     * @return ItemActionInterface[]
     */
    public function getItemActions(): array;

    /**
     * @return bool
     */
    public function hasListActions(): bool;

    /**
     * @return ListActionInterface[]
     */
    public function getListActions(): array;

    /**
     * @return bool
     */
    public function hasBulkActions(): bool;

    /**
     * @return BulkActionInterface[]
     */
    public function getBulkActions(): array;

    /**
     * @param array|object $item       The item
     * @param string       $columnName The column name
     *
     * @return mixed
     */
    public function getValue($item, $columnName);

    /**
     * @param array|object $item       The item
     * @param string       $columnName The column name
     *
     * @return string
     */
    public function getStringValue($item, $columnName): string;

    /**
     * @return string
     */
    public function getListTemplate(): string;

    /**
     * @return string
     */
    public function getAddTemplate(): string;

    /**
     * @return string
     */
    public function getEditTemplate(): string;

    /**
     * @return string
     */
    public function getDeleteTemplate(): string;

    /**
     * You can override this method to do some custom things you need to do when adding an entity.
     *
     * @param object $entity
     *
     * @return mixed
     */
    public function decorateNewEntity($entity);

    /**
     * Return total number of items.
     *
     * @return int
     */
    public function getCount(): int;

    /**
     * Return items on current page.
     *
     * @return mixed
     */
    public function getItems();

    /**
     * Bind request.
     */
    public function bindRequest(Request $request): void;

    /**
     * Get current pagerfanta.
     *
     * @return Pagerfanta
     */
    public function getPagerfanta(): ?Pagerfanta;

    /**
     * @return FilterBuilder
     */
    public function getFilterBuilder(): ?FilterBuilder;

    /**
     * Return current sorting column.
     *
     * @return string
     */
    public function getOrderBy(): string;

    /**
     * Return current sorting direction.
     *
     * @return string
     */
    public function getOrderDirection(): string;

    /**
     * Return extra parameters for use in list actions.
     *
     * @return array
     */
    public function getExtraParameters(): array;

    /**
     * Returns list title.
     *
     * @return null|string
     */
    public function getListTitle(): ?string;

    /**
     * Returns view title.
     *
     * @return null|string
     */
    public function getViewTitle(): ?string;

    /**
     * Returns edit title.
     *
     * @return null|string
     */
    public function getEditTitle(): ?string;

    /**
     * Returns new title.
     *
     * @return string
     */
    public function getNewTitle(): ?string;

    /**
     * Returns entity name singular.
     *
     * @return string
     */
    public function getEntityNameSingular(): string;

    /**
     * Returns entity name plural.
     *
     * @return string
     */
    public function getEntityNamePlural(): string;

    /**
     * Returns tab fields.
     *
     * @return null|array|string
     */
    public function getDefaultSort();

    /**
     * Returns default sort.
     *
     * @return null|array
     */
    public function getTabFields(): ?array;

    /**
     * Returns pagesize options.
     *
     * @return null|array
     */
    public function getPagesizeOptions(): ?array;

    /**
     * Returns pagesize.
     *
     * @return int
     */
    public function getPagesize(): int;

    /**
     * Returns default filters.
     *
     * @return array
     */
    public function getFilterDefaults(): array;
}
