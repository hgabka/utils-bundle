<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType\ORM;

use Hgabka\UtilsBundle\Helper\DateFormats;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;

/**
 * DateFilterType.
 */
class DateFilterType extends AbstractORMFilterType
{
    /**
     * @param string       $uniqueId The unique identifier
     * @param array<mixed> $data
     *
     * @throws BadRequestException
     */
    public function bindRequest(Request $request, array &$data, string $uniqueId): void
    {
        $data['comparator'] = $request->query->get('filter_comparator_' . $uniqueId);
        $data['value'] = $request->query->get('filter_value_' . $uniqueId);
    }

    /**
     * @param string       $uniqueId The unique identifier
     * @param array<mixed> $data
     */
    public function apply(array $data, string $uniqueId): void
    {
        if (isset($data['value']) && isset($data['comparator'])) {
            $dateTime = DateFormats::parse((string) $data['value']);

            if (null === $dateTime) {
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

    public function getTemplate(): string
    {
        return '@HgabkaUtils/FilterType/dateFilter.html.twig';
    }
}
