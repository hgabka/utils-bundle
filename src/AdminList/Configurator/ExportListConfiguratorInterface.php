<?php

namespace Hgabka\UtilsBundle\AdminList\Configurator;

use Iterator;
use Symfony\Component\HttpFoundation\Request;

interface ExportListConfiguratorInterface
{
    /**
     * @return array<mixed>
     */
    public function getExportFields(): array;

    public function addExportField(string $name, string $header): AbstractAdminListConfigurator;

    public function buildIterator(): void;

    public function getIterator(): Iterator;

    public function buildFilters(): void;

    public function bindRequest(Request $request): void;

    public function buildExportFields(): void;

    /**
     * @param array<mixed> $item
     */
    public function getStringValue(array|object $item, string $columnName): string;
}
