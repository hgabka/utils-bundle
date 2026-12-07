<?php

namespace Hgabka\UtilsBundle\AdminList;

interface ExportableInterface
{
    /**
     * @return array
     */
    public function getExportColumns(): array;

    /**
     * @return \Iterator
     */
    public function getIterator(): \Iterator;

    /**
     * @param array|object $item
     * @param string       $columnName
     *
     * @return string
     */
    public function getStringValue($item, $columnName): string;
}
