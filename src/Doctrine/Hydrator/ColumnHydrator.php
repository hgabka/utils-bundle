<?php

namespace Hgabka\UtilsBundle\Doctrine\Hydrator;

use Doctrine\DBAL\Exception;
use Doctrine\ORM\Internal\Hydration\AbstractHydrator;

class ColumnHydrator extends AbstractHydrator
{
    public const string HYDRATOR_NAME = 'column';

    /**
     * Hydrators all data at once.
     *
     * @throws Exception
     */
    protected function hydrateAllData(): mixed
    {
        return $this->statement()->fetchFirstColumn();
    }
}
