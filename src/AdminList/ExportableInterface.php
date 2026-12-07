<?php

namespace Hgabka\UtilsBundle\AdminList;

use Iterator;

interface ExportableInterface
{
    public function getExportColumns(): array;

    public function getIterator(): Iterator;

    /**
     * @param array|object $item
     * @param string       $columnName
     */
    public function getStringValue($item, $columnName): string;
}
