<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\Configurator\ExportListConfiguratorInterface;
use Symfony\Component\HttpFoundation\Request;

class ExportList implements ExportableInterface
{
    /**
     * @var ExportListConfiguratorInterface
     */
    private $configurator;

    public function __construct(ExportListConfiguratorInterface $configurator)
    {
        $this->configurator = $configurator;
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

    public function getIterator(): \Iterator
    {
        return $this->configurator->getIterator();
    }

    public function getStringValue($item, $columnName): string
    {
        return $this->configurator->getStringValue($item, $columnName);
    }
}
