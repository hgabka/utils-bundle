<?php

namespace Hgabka\UtilsBundle\Doctrine\Hydrator;

use Doctrine\DBAL\Exception;
use Doctrine\ORM\Internal\Hydration\AbstractHydrator;

class IndexedHydrator extends AbstractHydrator
{
    public const string HYDRATOR_NAME = 'indexed';

    /**
     * Hydrators all data at once.
     *
     * @throws Exception
     *
     * @return array<int|string, mixed>
     */
    protected function hydrateAllData(): mixed
    {
        return $this->statement()->fetchAllAssociativeIndexed();
    }
}
