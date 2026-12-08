<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\Configurator\ExportListConfiguratorInterface;
use Iterator;
use Symfony\Component\HttpFoundation\Request;

readonly class ExportList implements ExportableInterface
{
    public function __construct(private ExportListConfiguratorInterface $configurator)
    {
        $this->configurator->buildFilters();
        $this->configurator->buildExportFields();
        $this->configurator->buildIterator();
    }

    public function bindRequest(Request $request): void
    {
        $this->configurator->bindRequest($request);
    }

    public function getExportColumns(): array
    {
        return $this->configurator->getExportFields();
    }

    public function getIterator(): Iterator
    {
        return $this->configurator->getIterator();
    }

    public function getStringValue(array|object $item, string $columnName): string
    {
        return $this->configurator->getStringValue($item, $columnName);
    }
}
