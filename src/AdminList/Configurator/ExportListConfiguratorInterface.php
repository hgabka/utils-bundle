<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

interface ExportListConfiguratorInterface
{
    public function getExportFields(): array;

    public function addExportField($name, $header): AbstractAdminListConfigurator;

    public function buildIterator(): void;

    public function getIterator(): \Iterator;

    public function buildFilters(): void;

    public function buildExportFields(): void;

    public function getStringValue($item, $columnName): string;
}
