<?php

namespace Hgabka\UtilsBundle\Tests\AdminList\Fixtures;

use ArrayIterator;
use Hgabka\UtilsBundle\AdminList\Configurator\AbstractAdminListConfigurator;
use Iterator;
use Pagerfanta\Pagerfanta;

use function count;

/**
 * The smallest concrete configurator: what the abstract one does on its own can be tested with it.
 */
class ArrayConfigurator extends AbstractAdminListConfigurator
{
    public function __construct(private readonly array $items = [], private readonly string|array|null $defaultSort = null)
    {
    }

    public function getBundleName(): string
    {
        return 'HgabkaNodeBundle';
    }

    public function getEntityName(): string
    {
        return 'Page';
    }

    public function getEntityClass(): string
    {
        return 'App\\Entity\\Page';
    }

    public function buildFields(): void
    {
        $this->addField('title', 'Title', true);
        $this->addField('weight', 'Weight', false);
    }

    public function getEditUrlFor($item): array
    {
        return ['path' => 'edit', 'params' => []];
    }

    public function getDeleteUrlFor($item): array
    {
        return ['path' => 'delete', 'params' => []];
    }

    public function getCount(): int
    {
        return count($this->items);
    }

    public function getItems(): iterable
    {
        return new ArrayIterator($this->items);
    }

    public function getPagerfanta(): ?Pagerfanta
    {
        return null;
    }

    public function getIterator(): Iterator
    {
        return new ArrayIterator($this->items);
    }

    public function getDefaultSort(): string|array|null
    {
        return $this->defaultSort;
    }
}
