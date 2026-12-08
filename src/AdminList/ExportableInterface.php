<?php

namespace Hgabka\UtilsBundle\AdminList;

use Iterator;

interface ExportableInterface
{
    public function getExportColumns(): array;

    public function getIterator(): Iterator;

    public function getStringValue(array|object $item, string $columnName): string;
}
