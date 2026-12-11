<?php

namespace Hgabka\UtilsBundle\AdminList;

use Iterator;

interface ExportableInterface
{
    /**
     * @return array<mixed>
     */
    public function getExportColumns(): array;

    public function getIterator(): Iterator;

    /**
     * @param array<mixed> $item
     */
    public function getStringValue(array|object $item, string $columnName): string;
}
