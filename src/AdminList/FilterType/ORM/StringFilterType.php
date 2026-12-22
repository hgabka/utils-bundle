<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType\ORM;

use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;

/**
 * StringFilterType.
 */
class StringFilterType extends AbstractORMFilterType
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
                case 'equals':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->eq($colName, ':var_' . $uniqueId));
                    $this->queryBuilder->setParameter('var_' . $uniqueId, $data['value']);

                    break;
                case 'notequals':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->neq($colName, ':var_' . $uniqueId));
                    $this->queryBuilder->setParameter('var_' . $uniqueId, $data['value']);

                    break;
                case 'contains':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->like($colName, ':var_' . $uniqueId));
                    $this->queryBuilder->setParameter('var_' . $uniqueId, '%' . $data['value'] . '%');

                    break;
                case 'doesnotcontain':
                    $this->queryBuilder->andWhere($this->getAlias() . $colName . ' NOT LIKE :var_' . $uniqueId);
                    $this->queryBuilder->setParameter('var_' . $uniqueId, '%' . $data['value'] . '%');

                    break;
                case 'startswith':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->like($colName, ':var_' . $uniqueId));
                    $this->queryBuilder->setParameter('var_' . $uniqueId, $data['value'] . '%');

                    break;
                case 'endswith':
                    $this->queryBuilder->andWhere($this->queryBuilder->expr()->like($colName, ':var_' . $uniqueId));
                    $this->queryBuilder->setParameter('var_' . $uniqueId, '%' . $data['value']);

                    break;
            }
        }
    }

    public function getTemplate(): string
    {
        return '@HgabkaUtils/FilterType/stringFilter.html.twig';
    }
}
