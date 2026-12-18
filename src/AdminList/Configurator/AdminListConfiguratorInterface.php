<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

use Hgabka\UtilsBundle\AdminList\BulkAction\BulkActionInterface;
use Hgabka\UtilsBundle\AdminList\Field;
use Hgabka\UtilsBundle\AdminList\FilterBuilder;
use Hgabka\UtilsBundle\AdminList\ItemAction\ItemActionInterface;
use Hgabka\UtilsBundle\AdminList\ListAction\ListActionInterface;
use InvalidArgumentException;
use Pagerfanta\Pagerfanta;
use Symfony\Component\Form\AbstractType;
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
     * @param array<string, mixed>|object $item
     *
     * @return array<mixed>
     */
    public function getEditUrlFor(mixed $item): array;

    /**
     * Configure the types of items you can add.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     */
    public function getAddUrlFor(array $params = []): array;

    /**
     * Get the delete url for the given $item.
     *
     * @param array<string, mixed>|object $item
     *
     * @return array<mixed>
     */
    public function getDeleteUrlFor(mixed $item): array;

    /**
     * Return the url to list all the items.
     *
     * @return array<string, mixed>
     */
    public function getIndexUrl(): array;

    /**
     * Return the url to setting pagesize.
     *
     * @return array<string, mixed>
     */
    public function getPagesizeUrl(): array;

    /**
     * Return the url to view the given $item.
     *
     * @param array<string, mixed>|object $item
     *
     * @return array<string, mixed>
     */
    public function getViewUrlFor(array|object $item): array;

    /**
     * Get the url to export the listed items.
     *
     * @return array{path: string, params: array<string, mixed>}
     */
    public function getExportUrl(): array;

    /**
     * @throws InvalidArgumentException
     *
     * @return class-string<AbstractType> FQCN of form type
     */
    public function getAdminType(object $entity): string;

    /**
     * @param array<mixed> $item
     */
    public function canEdit(array|object $item): bool;

    /**
     * @param mixed $item
     */
    public function canView(mixed $item): bool;

    /**
     * Configure if it's possible to delete the given $item.
     *
     * @param array<mixed> $item
     */
    public function canDelete(array|object $item): bool;

    /**
     * Configure if it's possible to add new items.
     */
    public function canAdd(): bool;

    /**
     * Configure if it's possible to add new items.
     */
    public function canExport(): bool;

    /**
     * @return array<mixed>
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
     * @param array<mixed> $item
     *
     * @return mixed
     */
    public function getValue(array|object $item, string $columnName);

    /**
     * @param array<mixed> $item
     */
    public function getStringValue(array|object $item, string $columnName): string;

    public function getListTemplate(): string;

    public function getAddTemplate(): string;

    public function getEditTemplate(): string;

    public function getDeleteTemplate(): string;

    /**
     * You can override this method to do some custom things you need to do when adding an entity.
     *
     * @return mixed
     */
    public function decorateNewEntity(object $entity);

    /**
     * Return total number of items.
     */
    public function getCount(): int;

    /**
     * Return items on current page.
     *
     * @return iterable<mixed>
     */
    public function getItems(): iterable;

    /**
     * Bind request.
     */
    public function bindRequest(Request $request): void;

    /**
     * Get current pagerfanta.
     */
    /**
     * @return null|Pagerfanta<mixed>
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
     *
     * @return array<mixed>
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
     * @return null|array<mixed>|string
     */
    public function getDefaultSort();

    /**
     * Returns default sort.
     *
     * @return array<mixed>
     */
    public function getTabFields(): ?array;

    /**
     * Returns pagesize options.
     *
     * @return array<mixed>
     */
    public function getPagesizeOptions(): ?array;

    /**
     * Returns pagesize.
     */
    public function getPagesize(): int;

    /**
     * Returns default filters.
     *
     * @return array<mixed>
     */
    public function getFilterDefaults(): array;
}
