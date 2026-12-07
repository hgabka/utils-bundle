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
     */
    public function getEditUrlFor($item): array;

    /**
     * Configure the types of items you can add.
     */
    public function getAddUrlFor(array $params = []): array;

    /**
     * Get the delete url for the given $item.
     *
     * @param array|object $item
     */
    public function getDeleteUrlFor($item): array;

    /**
     * Return the url to list all the items.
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
     */
    public function canEdit($item): bool;

    public function canView($item): bool;

    /**
     * Configure if it's possible to delete the given $item.
     *
     * @param array|object $item
     */
    public function canDelete($item): bool;

    /**
     * Configure if it's possible to add new items.
     */
    public function canAdd(): bool;

    /**
     * Configure if it's possible to add new items.
     */
    public function canExport(): bool;

    public function getSortFields(): array;

    /**
     * @return Field[]
     */
    public function getFields(): array;

    /**
     * @return Field[]
     */
    public function getExportFields(): array;

    public function hasItemActions(): bool;

    /**
     * @return ItemActionInterface[]
     */
    public function getItemActions(): array;

    public function hasListActions(): bool;

    /**
     * @return ListActionInterface[]
     */
    public function getListActions(): array;

    public function hasBulkActions(): bool;

    /**
     * @return BulkActionInterface[]
     */
    public function getBulkActions(): array;

    /**
     * @param array|object $item       The item
     * @param string       $columnName The column name
     */
    public function getValue($item, $columnName);

    /**
     * @param array|object $item       The item
     * @param string       $columnName The column name
     */
    public function getStringValue($item, $columnName): string;

    public function getListTemplate(): string;

    public function getAddTemplate(): string;

    public function getEditTemplate(): string;

    public function getDeleteTemplate(): string;

    /**
     * You can override this method to do some custom things you need to do when adding an entity.
     *
     * @param object $entity
     */
    public function decorateNewEntity($entity);

    /**
     * Return total number of items.
     */
    public function getCount(): int;

    /**
     * Return items on current page.
     */
    public function getItems();

    /**
     * Bind request.
     */
    public function bindRequest(Request $request): void;

    /**
     * Get current pagerfanta.
     */
    public function getPagerfanta(): ?Pagerfanta;

    public function getFilterBuilder(): ?FilterBuilder;

    /**
     * Return current sorting column.
     */
    public function getOrderBy(): string;

    /**
     * Return current sorting direction.
     */
    public function getOrderDirection(): string;

    /**
     * Return extra parameters for use in list actions.
     */
    public function getExtraParameters(): array;

    /**
     * Returns list title.
     */
    public function getListTitle(): ?string;

    /**
     * Returns view title.
     */
    public function getViewTitle(): ?string;

    /**
     * Returns edit title.
     */
    public function getEditTitle(): ?string;

    /**
     * Returns new title.
     */
    public function getNewTitle(): ?string;

    /**
     * Returns entity name singular.
     */
    public function getEntityNameSingular(): string;

    /**
     * Returns entity name plural.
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
     */
    public function getTabFields(): ?array;

    /**
     * Returns pagesize options.
     */
    public function getPagesizeOptions(): ?array;

    /**
     * Returns pagesize.
     */
    public function getPagesize(): int;

    /**
     * Returns default filters.
     */
    public function getFilterDefaults(): array;
}
