<?php

namespace Hgabka\UtilsBundle\AdminList;

use Hgabka\UtilsBundle\AdminList\Configurator\AdminListConfiguratorInterface;
use Hgabka\UtilsBundle\AdminList\Configurator\ExportListConfiguratorInterface;

/**
 * AdminListFactory.
 */
readonly class AdminListFactory
{
    public function createList(AdminListConfiguratorInterface $configurator): AdminList
    {
        return new AdminList($configurator);
    }

    public function createExportList(ExportListConfiguratorInterface $configurator): ExportList
    {
        return new ExportList($configurator);
    }
}
