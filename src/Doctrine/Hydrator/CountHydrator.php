<?php

namespace Hgabka\UtilsBundle\Doctrine\Hydrator;

use Doctrine\DBAL\Exception;
use Doctrine\ORM\Internal\Hydration\AbstractHydrator;

class CountHydrator extends AbstractHydrator
{
    public const string HYDRATOR_NAME = 'count';
    public const string FIELD = 'count';

    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    protected function hydrateAllData(): mixed
    {
        return (int) $this->statement()->fetchOne();
    }
}
