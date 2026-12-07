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
    public function createList(AdminListConfiguratorInterface $configurator): AdminList
    {
        return new AdminList($configurator);
    }

    public function createExportList(ExportListConfiguratorInterface $configurator): ExportList
    {
        return new ExportList($configurator);
    }
}
