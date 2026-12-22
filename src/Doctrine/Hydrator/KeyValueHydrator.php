<?php

namespace Hgabka\UtilsBundle\Doctrine\Hydrator;

use Doctrine\DBAL\Exception;
use Doctrine\ORM\Internal\Hydration\AbstractHydrator;

use function count;

class KeyValueHydrator extends AbstractHydrator
{
    public const string HYDRATOR_NAME = 'key_value';

    /**
     * Hydrators all data at once.
     *
     * @throws Exception
     *
     * @return array<int|string, mixed>
     */
    protected function hydrateAllData(): mixed
    {
        return $this->statement()->fetchAllKeyValue();
    }

    /**
     * Hydrates a row.
     */
    protected function hydrateRowData(array $row, array &$result): void
    {
        if (0 === count($row)) {
            return;
        }

        $keys = array_keys($row);

        $id = $row[$keys[0]];

        if (2 === count($row)) {
            $value = $row[$keys[1]];
        } else {
            array_shift($row);
            $value = $row;
        }

        $result[$id] = $value;
    }
}
