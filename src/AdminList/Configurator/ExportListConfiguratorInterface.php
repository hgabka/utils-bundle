<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

use Iterator;

interface ExportListConfiguratorInterface
{
    public function getExportFields(): array;

    public function addExportField(string $name, string $header): AbstractAdminListConfigurator;

    public function buildIterator(): void;

    public function getIterator(): Iterator;

    public function buildFilters(): void;

    public function buildExportFields(): void;

    public function getStringValue(array|object $item, string $columnName): string;
}
