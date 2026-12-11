<?php

namespace Hgabka\UtilsBundle\Doctrine\Hydrator;

use Doctrine\ORM\Internal\Hydration\AbstractHydrator;

class CountHydrator extends AbstractHydrator
{
    public const string HYDRATOR_NAME = 'count';
    public const string FIELD = 'count';

    /**
     * {@inheritdoc}
     */
    protected function hydrateAllData(): mixed
    {
        return (int) $this->statement()->fetchOne();
    }
}
