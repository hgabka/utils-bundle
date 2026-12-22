<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType\ORM;

use Doctrine\DBAL\ArrayParameterType;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;

/**
 * EnumerationFilterType.
 */
class EnumerationFilterType extends AbstractORMFilterType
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
            $colName = false === stripos($this->columnName, '.') ? $this->getAlias() . $this->columnName : $this->columnName;

            switch ($data['comparator']) {
                case 'in':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->in($colName, ':var_' . $uniqueId));
                    $this->queryBuilder->setParameter('var_' . $uniqueId, $data['value'], ArrayParameterType::STRING);

                    break;
                case 'notin':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->notIn($colName, ':var_' . $uniqueId));
                    $this->queryBuilder->setParameter('var_' . $uniqueId, $data['value'], ArrayParameterType::STRING);

                    break;
            }
        }
    }

    public function getTemplate(): string
    {
        return '@HgabkaUtils/FilterType/enumerationFilter.html.twig';
    }
}
