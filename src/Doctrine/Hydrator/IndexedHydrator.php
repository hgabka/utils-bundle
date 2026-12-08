<?php

namespace Hgabka\UtilsBundle\Doctrine\Hydrator;

use Doctrine\ORM\Internal\Hydration\AbstractHydrator;

class IndexedHydrator extends AbstractHydrator
{
    public const string HYDRATOR_NAME = 'indexed';

    /**
     * Hydrators all data at once.
     *
     * @return array
     */
    protected function hydrateAllData(): mixed
    {
        return $this->_stmt->fetchAllAssociativeIndexed();
    }
}
