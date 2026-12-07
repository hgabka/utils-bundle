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
     *
     * @return AdminList
     */
    public function createList(AdminListConfiguratorInterface $configurator): \Hgabka\UtilsBundle\AdminList\AdminList
    {
        return new AdminList($configurator);
    }

    /**
     * @param $configurator
     *
     * @return ExportList
     */
    public function createExportList(ExportListConfiguratorInterface $configurator): \Hgabka\UtilsBundle\AdminList\ExportList
    {
        return new ExportList($configurator);
    }
}
