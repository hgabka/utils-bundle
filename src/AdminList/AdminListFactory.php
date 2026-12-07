<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\Configurator\AdminListConfiguratorInterface;
use KHgabka\UtilsBundle\AdminList\Configurator\ExportListConfiguratorInterface;

/**
 * AdminListFactory.
 */
class AdminListFactory
{
    /**
     * @param AdminListConfiguratorInterface $configurator The configurator
     */
    public function createList(AdminListConfiguratorInterface $configurator): \Hgabka\UtilsBundle\AdminList\AdminList
    {
        return new AdminList($configurator);
    }

    public function createExportList(ExportListConfiguratorInterface $configurator): \Hgabka\UtilsBundle\AdminList\ExportList
    {
        return new ExportList($configurator);
    }
}
