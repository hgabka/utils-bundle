<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

use DateTimeInterface;
use Doctrine\ORM\PersistentCollection;
use Hgabka\UtilsBundle\AdminList\BulkAction\BulkActionInterface;
use Hgabka\UtilsBundle\AdminList\Field;
use Hgabka\UtilsBundle\AdminList\FieldAlias;
use Hgabka\UtilsBundle\AdminList\FilterBuilder;
use Hgabka\UtilsBundle\AdminList\FilterType\FilterTypeInterface;
use Hgabka\UtilsBundle\AdminList\ItemAction\ItemActionInterface;
use Hgabka\UtilsBundle\AdminList\ItemAction\SimpleItemAction;
use Hgabka\UtilsBundle\AdminList\ListAction\ListActionInterface;
use InvalidArgumentException;
use Stringable;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\Exception\UnexpectedValueException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PropertyAccess\Exception\AccessException;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Symfony\Component\PropertyAccess\PropertyAccess;

use function in_array;
use function is_array;
use function is_bool;
use function is_object;
use function is_scalar;
use function is_string;

/**
 * Abstract admin list configurator, this implements the most common functionality from the
 * AdminListConfiguratorInterface and ExportListConfiguratorInterface.
 */
abstract class AbstractAdminListConfigurator implements AdminListConfiguratorInterface, ExportListConfiguratorInterface
{
    public const string SUFFIX_ADD = 'add';
    public const string SUFFIX_EDIT = 'edit';
    public const string SUFFIX_EXPORT = 'export';
    public const string SUFFIX_PAGESIZE = 'set_pagesize';
    public const string SUFFIX_DELETE = 'delete';
    public const string SUFFIX_VIEW = 'view';

    /**
     * @var int
     */
    protected mixed $page = 1;

    /**
     * @var null|int
     */
    protected mixed $pagesize = null;

    /**
     * @var string
     */
    protected mixed $orderBy = '';

    /**
     * @var string
     */
    protected mixed $orderDirection = '';

    /**
     * @var Field[]
     */
    private array $fields = [];

    /**
     * @var Field[]
     */
    private array $exportFields = [];

    /**
     * @var ItemActionInterface[]
     */
    private array $itemActions = [];

    /**
     * @var ListActionInterface[]
     */
    private array $listActions = [];

    /**
     * @var BulkActionInterface[]
     */
    private array $bulkActions = [];

    /** @var null|class-string<AbstractType> */
    private ?string $type = null;

    /** @var array<mixed> */
    private ?array $typeOptions = [];

    private ?string $listTemplate = '@HgabkaUtils/Default/list.html.twig';

    private ?string $addTemplate = '@HgabkaUtils/Default/add_or_edit.html.twig';

    private ?string $editTemplate = '@HgabkaUtils/Default/add_or_edit.html.twig';

    private ?string $viewTemplate = '@HgabkaUtils/Default/view.html.twig';

    private ?string $deleteTemplate = '@HgabkaUtils/Default/delete.html.twig';

    private ?FilterBuilder $filterBuilder = null;

    /**
     * Return current bundle name.
     */
    abstract public function getBundleName(): string;

    /**
     * Return current entity name.
     */
    abstract public function getEntityName(): string;

    abstract public function getEntityClass(): string;

    /**
     * Return default repository name.
     */
    public function getRepositoryName(): string
    {
        return $this->getEntityClass();
    }

    /**
     * Configure the fields you can filter on.
     */
    public function buildFilters(): void
    {
    }

    /**
     * Configure the actions for each line.
     */
    public function buildItemActions(): void
    {
    }

    /**
     * Configure the actions that can be executed on the whole list.
     */
    public function buildListActions(): void
    {
    }

    /**
     * Configure the export fields.
     */
    public function buildExportFields(): void
    {
        /*
         * This is only here to prevent a BC break!!!
         *
         * Just override this function if you want to set your own fields...
         */
        if (empty($this->fields)) {
            $this->buildFields();
        }
    }

    /**
     * Build iterator (if needed).
     */
    public function buildIterator(): void
    {
    }

    /**
     * Reset all built members.
     */
    public function resetBuilds(): void
    {
        $this->fields = [];
        $this->exportFields = [];
        $this->filterBuilder = null;
        $this->itemActions = [];
        $this->listActions = [];
    }

    /**
     * Configure the types of items you can add.
     *
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     */
    public function getAddUrlFor(array $params = []): array
    {
        $params = array_merge($params, $this->getExtraParameters());

        $friendlyName = explode('\\', $this->getEntityName());
        $friendlyName = array_pop($friendlyName);
        $re = '/(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/';
        $superFriendlyName = implode(' ', preg_split($re, $friendlyName) ?: [$friendlyName]);

        return [
            $superFriendlyName => [
                'path' => $this->getPathByConvention($this::SUFFIX_ADD),
                'params' => $params,
            ],
        ];
    }

    /**
     * Get the url to export the listed items.
     */
    public function getExportUrl(): array
    {
        $params = $this->getExtraParameters();

        return [
            'path' => $this->getPathByConvention($this::SUFFIX_EXPORT),
            'params' => array_merge(['_format' => 'csv'], $params),
        ];
    }

    public function getViewUrlFor(array|object $item): array
    {
        if (is_object($item)) {
            $id = $this->getItemId($item);
        } else {
            $id = $item['id'];
        }
        $params = ['id' => $id];
        $params = array_merge($params, $this->getExtraParameters());

        return [
            'path' => $this->getPathByConvention($this::SUFFIX_VIEW),
            'params' => $params,
        ];
    }

    /**
     * Return the url to list all the items.
     */
    public function getIndexUrl(): array
    {
        $params = $this->getExtraParameters();

        return [
            'path' => $this->getPathByConvention(),
            'params' => $params,
        ];
    }

    /**
     * Return the url to setting pagesize.
     */
    public function getPagesizeUrl(): array
    {
        $params = $this->getExtraParameters();

        return [
            'path' => $this->getPathByConvention($this::SUFFIX_PAGESIZE),
            'params' => $params,
        ];
    }

    /**
     * @throws InvalidArgumentException
     *
     * @return class-string<AbstractType>
     */
    public function getAdminType(object $entity): string
    {
        if (null !== $this->type) {
            return $this->type;
        }

        if (method_exists($entity, 'getAdminType')) {
            return $entity->getAdminType();
        }

        throw new InvalidArgumentException('You need to implement the getAdminType method in ' . static::class . ' or ' . $entity::class);
    }

    /**
     * @param null|class-string<AbstractType> $type
     */
    public function setAdminType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    /**
     * @param array<string, mixed> $typeOptions
     */
    public function setAdminTypeOptions(?array $typeOptions): self
    {
        $this->typeOptions = $typeOptions;

        return $this;
    }

    /**
     * Return the default form admin type options.
     *
     * @return array<mixed>
     */
    public function getAdminTypeOptions(): array
    {
        return $this->typeOptions;
    }

    /**
     * @param array<mixed> $item
     */
    public function canEdit(array|object $item): bool
    {
        return true;
    }

    /**
     * Configure if it's possible to delete the given $item.
     *
     * @param array<mixed> $item
     */
    public function canDelete(array|object $item): bool
    {
        return true;
    }

    /**
     * Configure if it's possible to add new items.
     */
    public function canAdd(): bool
    {
        return true;
    }

    /**
     * @param mixed $item
     */
    public function canView(mixed $item): bool
    {
        return false;
    }

    /**
     * Configure if it's possible to add new items.
     */
    public function canExport(): bool
    {
        return false;
    }

    /**
     * @param string $name   The field name
     * @param string $header The header title
     * @param bool   $sort   Sortable column or not
     */
    public function addField(string $name, string $header, bool $sort, ?string $template = null, ?FieldAlias $alias = null): self
    {
        $this->fields[] = new Field($name, $header, $sort, $template, $alias);

        return $this;
    }

    /**
     * @param string $name   The field name
     * @param string $header The header title
     */
    public function addExportField(string $name, string $header, ?string $template = null, ?FieldAlias $alias = null): self
    {
        $this->exportFields[] = new Field($name, $header, false, $template, $alias);

        return $this;
    }

    /**
     * @param FilterTypeInterface  $type    The filter type
     * @param array<string, mixed> $options
     */
    public function addFilter(
        string $columnName,
        ?FilterTypeInterface $type = null,
        ?string $filterName = null,
        array $options = [],
    ): self {
        $this->getFilterBuilder()->add($columnName, $type, $filterName, $options);

        return $this;
    }

    public function getLimit(): int
    {
        return 10;
    }

    /**
     * @return array<mixed>
     */
    public function getSortFields(): array
    {
        $array = [];
        foreach ($this->getFields() as $field) {
            if ($field->isSortable()) {
                $array[] = $field->getName();
            }
        }

        return $array;
    }

    /**
     * @return Field[]
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * @return Field[]
     */
    public function getExportFields(): array
    {
        if (empty($this->exportFields)) {
            return $this->fields;
        }

        return $this->exportFields;
    }

    /**
     * @param string   $label          The label, only used when the template equals null
     * @param callable $routeGenerator The generator used to generate the url of an item, when generating the item will
     *                                 be provided
     * @param string   $icon           The icon, only used when the template equals null
     * @param string   $template       The template, when not specified the label is shown
     */
    public function addSimpleItemAction(string $label, mixed $routeGenerator, string $icon, ?string $template = null): self
    {
        return $this->addItemAction(new SimpleItemAction($routeGenerator, $icon, $label, $template));
    }

    public function addItemAction(ItemActionInterface $itemAction): self
    {
        $this->itemActions[] = $itemAction;

        return $this;
    }

    public function hasItemActions(): bool
    {
        return !empty($this->itemActions);
    }

    /**
     * @return ItemActionInterface[]
     */
    public function getItemActions(): array
    {
        return $this->itemActions;
    }

    public function addListAction(ListActionInterface $listAction): AdminListConfiguratorInterface
    {
        $this->listActions[] = $listAction;

        return $this;
    }

    public function hasListActions(): bool
    {
        return !empty($this->listActions);
    }

    /**
     * @return ListActionInterface[]
     */
    public function getListActions(): array
    {
        return $this->listActions;
    }

    public function addBulkAction(BulkActionInterface $bulkAction): AdminListConfiguratorInterface
    {
        $this->bulkActions[] = $bulkAction;

        return $this;
    }

    public function hasBulkActions(): bool
    {
        return !empty($this->bulkActions);
    }

    /**
     * @return BulkActionInterface[]
     */
    public function getBulkActions(): array
    {
        return $this->bulkActions;
    }

    public function getListTemplate(): string
    {
        return $this->listTemplate;
    }

    public function setListTemplate(?string $template): AdminListConfiguratorInterface
    {
        $this->listTemplate = $template;

        return $this;
    }

    /**
     * @param array<mixed> $item
     *
     * @throws AccessException
     * @throws UnexpectedTypeException
     * @throws \Symfony\Component\PropertyAccess\Exception\InvalidArgumentException
     *
     * @return mixed
     */
    public function getValue(array|object $item, string $columnName): mixed
    {
        if (is_array($item)) {
            if (isset($item[$columnName])) {
                return $item[$columnName];
            }

            return '';
        }

        $accessor = PropertyAccess::createPropertyAccessor();

        if ($accessor->isReadable($item, $columnName)) {
            $result = $accessor->getValue($item, $columnName);
        } else {
            return sprintf('undefined function [get/is/has]%s()', $columnName);
        }

        return $result;
    }

    /**
     * @param array<mixed> $item
     *
     * @throws AccessException
     * @throws UnexpectedTypeException
     * @throws \Symfony\Component\PropertyAccess\Exception\InvalidArgumentException
     */
    public function getStringValue(array|object $item, string $columnName): string
    {
        $result = $this->getValue($item, $columnName);
        if (is_bool($result)) {
            return $result ? '<i style="font-size:17px;color:green" class="fa fa-check"></i>' : '<i style="font-size:17px;color:red" class="fa fa-ban"></i>';
        }
        if ($result instanceof DateTimeInterface) {
            return $result->format('Y-m-d H:i:s');
        }
        if ($result instanceof PersistentCollection) {
            $results = [];
            // @var Object $entry
            foreach ($result as $entry) {
                $results[] = $entry->getName();
            }
            if (empty($results)) {
                return '';
            }

            return implode(', ', $results);
        }
        if (is_array($result)) {
            return implode(', ', $result);
        }

        // a nullable column, a number, a text or an object that can be turned into a text
        return null === $result || !(is_scalar($result) || $result instanceof Stringable) ? '' : (string) $result;
    }

    public function getAddTemplate(): string
    {
        return $this->addTemplate;
    }

    public function setAddTemplate(?string $template): AdminListConfiguratorInterface
    {
        $this->addTemplate = $template;

        return $this;
    }

    public function getViewTemplate(): string
    {
        return $this->viewTemplate;
    }

    public function setViewTemplate(?string $template): AdminListConfiguratorInterface
    {
        $this->viewTemplate = $template;

        return $this;
    }

    public function getEditTemplate(): string
    {
        return $this->editTemplate;
    }

    public function setEditTemplate(?string $template): AdminListConfiguratorInterface
    {
        $this->editTemplate = $template;

        return $this;
    }

    public function getDeleteTemplate(): string
    {
        return $this->deleteTemplate;
    }

    public function setDeleteTemplate(?string $template): AdminListConfiguratorInterface
    {
        $this->deleteTemplate = $template;

        return $this;
    }

    /**
     * You can override this method to do some custom things you need to do when adding an entity.
     *
     * @return mixed
     */
    public function decorateNewEntity(object $entity): mixed
    {
        return $entity;
    }

    public function getFilterBuilder(): ?FilterBuilder
    {
        if (null === $this->filterBuilder) {
            $this->filterBuilder = new FilterBuilder();
        }

        return $this->filterBuilder;
    }

    public function setFilterBuilder(FilterBuilder $filterBuilder): self
    {
        $this->filterBuilder = $filterBuilder;

        return $this;
    }

    /**
     * Bind current request.
     *
     * @throws BadRequestException
     * @throws SessionNotFoundException
     * @throws UnexpectedValueException
     */
    public function bindRequest(Request $request): void
    {
        $query = $request->query;
        $session = $request->getSession();

        $adminListName = 'listconfig_' . \Hgabka\UtilsBundle\Helper\RequestHelper::get($request, '_route');
        $adminListName = str_replace('_set_pagesize', '', $adminListName);

        $this->page = $query->has('pagesize') ? 1 : $query->getInt('page', 1);
        $this->pagesize = $query->getInt('pagesize', $this->getLimit());

        // Allow alphanumeric, _ & . in order by parameter!
        $this->orderBy = preg_replace('/[^[a-zA-Z0-9\_\.]]/', '', $request->query->get('orderBy', ''));
        $this->orderDirection = $request->query->getAlpha('orderDirection', '');

        // there is a session and the filter param is not set
        if ($session->has($adminListName) && !$query->has('filter')) {
            $adminListSessionData = $request->getSession()->get($adminListName);
            if (!$query->has('page')) {
                $this->page = $query->has('pagesize') ? 1 : $adminListSessionData['page'];
            }

            if (!$query->has('pagesize')) {
                $this->pagesize = $adminListSessionData['pagesize'] ?? $this->getLimit();
            }

            if (!$query->has('orderBy')) {
                $this->orderBy = $adminListSessionData['orderBy'];
            }

            if (!$query->has('orderDirection')) {
                $this->orderDirection = $adminListSessionData['orderDirection'];
            }
        } else {
            $adminListSessionData = $request->getSession()->get($adminListName);
            if (!$query->has('pagesize')) {
                $this->pagesize = $adminListSessionData['pagesize'] ?? $this->getLimit();
            }
            if (!$query->has('orderBy')) {
                if (empty($adminListSessionData['orderBy'])) {
                    $sort = $this->getDefaultSort();
                    if (!empty($sort)) {
                        if (is_string($sort)) {
                            $this->orderBy = $sort;
                            $this->orderDirection = 'ASC';
                        } elseif (is_array($sort)) {
                            $this->orderBy = $sort[0];
                            $this->orderDirection = in_array(strtoupper($sort[1]), ['ASC', 'DESC'], true) ? strtoupper($sort[1]) : 'ASC';
                        }
                    }
                } else {
                    $this->orderBy = $adminListSessionData['orderBy'];
                    $this->orderDirection = $adminListSessionData['orderDirection'];
                }
            }
        }

        // save current parameters
        $session->set(
            $adminListName,
            [
                'page' => $this->page,
                'pagesize' => $this->pagesize,
                'orderBy' => $this->orderBy,
                'orderDirection' => $this->orderDirection,
            ]
        );
        $this->getFilterBuilder()->bindRequest($request, $this->createFilterDefaults());
    }

    /**
     * Return current page.
     */
    public function getPage(): int
    {
        return (int) $this->page;
    }

    /**
     * Return current sorting column.
     */
    public function getOrderBy(): string
    {
        return (string) $this->orderBy;
    }

    /**
     * Return current sorting direction.
     */
    public function getOrderDirection(): string
    {
        return (string) $this->orderDirection;
    }

    public function getPathByConvention(?string $suffix = null): string
    {
        $entityName = strtolower($this->getEntityName());
        $entityName = str_replace('\\', '_', $entityName);
        if (empty($suffix)) {
            return sprintf('%s_admin_%s', strtolower($this->getBundleName()), $entityName);
        }

        return sprintf('%s_admin_%s_%s', strtolower($this->getBundleName()), $entityName, $suffix);
    }

    /**
     * Get controller path.
     */
    public function getControllerPath(): string
    {
        return sprintf('%s:%s', $this->getBundleName(), $this->getEntityName());
    }

    /**
     * Return extra parameters for use in list actions.
     *
     * @return array<mixed>
     */
    public function getExtraParameters(): array
    {
        return [];
    }

    /**
     * Return list title.
     */
    public function getListTitle(): ?string
    {
        return 'kuma_admin_list.list.title';
    }

    /**
     * Returns edit title.
     */
    public function getViewTitle(): ?string
    {
        return 'kuma_admin_list.view.title';
    }

    /**
     * Returns edit title.
     */
    public function getEditTitle(): ?string
    {
        return 'kuma_admin_list.edit.title';
    }

    /**
     * Returns new title.
     */
    public function getNewTitle(): ?string
    {
        return 'kuma_admin_list.new.title';
    }

    /**
     * Returns entity name singular.
     */
    public function getEntityNameSingular(): string
    {
        return $this->getEntityName();
    }

    /**
     * Returns entity name plural.
     */
    public function getEntityNamePlural(): string
    {
        return $this->getEntityName() . 's';
    }

    /**
     * Returns tab fields.
     *
     * @return null|array<mixed>|string
     */
    public function getDefaultSort()
    {
        return null;
    }

    /**
     * Returns tab fields.
     *
     * @return array<mixed>
     */
    public function getTabFields(): ?array
    {
        return null;
    }

    /**
     * Returns pagesize options.
     *
     * @return array<mixed>
     */
    public function getPagesizeOptions(): ?array
    {
        return null;
    }

    /**
     * Returns pagesize.
     */
    public function getPagesize(): int
    {
        return $this->pagesize ?? $this->getLimit();
    }

    /**
     * Returns default filters.
     *
     * @return array<mixed>
     */
    public function getFilterDefaults(): array
    {
        return [];
    }

    /**
     * The identifier of the item (an entity or an object with a getId() method).
     */
    protected function getItemId(object $item): mixed
    {
        return method_exists($item, 'getId') ? $item->getId() : null;
    }

    /**
     * Creates filter defaults in the required format.
     *
     * @return array<mixed>
     */
    protected function createFilterDefaults(): array
    {
        $defaults = $this->getFilterDefaults();
        if (empty($defaults)) {
            return [];
        }
        $columns = [];
        $ids = [];
        $comparators = [];
        $values = [];
        $id = 1;
        foreach ($defaults as $column => $data) {
            $ids[] = $id;
            $columns[$id] = $column;
            if (isset($data['comparator'])) {
                $comparators[$id] = $data['comparator'];
                $values[$id] = $data['value'] ?? 0;
            } else {
                $comparators[$id] = null;
                $values[$id] = $data['value'] ?? $data;
            }

            ++$id;
        }

        $result = [
            'filter_columnname' => [],
            'filter_uniquefilterid' => [],
        ];
        foreach ($ids as $id) {
            $result['filter_columnname'][] = $columns[$id];
            $result['filter_uniquefilterid'][] = $id;
            if (!empty($comparators[$id])) {
                $result['filter_comparator_' . $id] = $comparators[$id];
            }
            $result['filter_value_' . $id] = $values[$id];
        }

        return $result;
    }
}
