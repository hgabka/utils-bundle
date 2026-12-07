<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType\ORM;

use DateTime;
use Symfony\Component\HttpFoundation\Request;

/**
 * DateFilterType.
 */
class DateFilterType extends AbstractORMFilterType
{
    /**
     * @param Request $request  The request
     * @param array   &$data    The data
     * @param string  $uniqueId The unique identifier
     */
    public function bindRequest(Request $request, array &$data, $uniqueId): void
    {
        $data['comparator'] = $request->query->get('filter_comparator_' . $uniqueId);
        $data['value'] = $request->query->get('filter_value_' . $uniqueId);
    }

    /**
     * @param array  $data     The data
     * @param string $uniqueId The unique identifier
     */
    public function apply(array $data, $uniqueId): void
    {
        if (isset($data['value']) && isset($data['comparator'])) {
            $dateTime = DateTime::createFromFormat('Y-m-d', $data['value']);

            if (false === $dateTime) {
                // Failed to create DateTime object.
                return;
            }

            $date = $dateTime->format('Y-m-d');
            $colName = false === stripos($this->columnName, '.') ? $this->getAlias() . $this->columnName : $this->columnName;

            switch ($data['comparator']) {
                case 'before':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->lte($colName, ':var_' . $uniqueId));

                    break;
                case 'after':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->gt($colName, ':var_' . $uniqueId));

                    break;
            }
            $this->queryBuilder->setParameter('var_' . $uniqueId, $date);
        }
    }

    /**
     * @return string
     */
    public function getTemplate(): string
    {
        return '@HgabkaUtils/FilterType/dateFilter.html.twig';
    }
}
