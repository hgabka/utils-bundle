<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType\ORM;

use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;

use function in_array;

/**
 * BooleanFilterType.
 */
class BooleanFilterType extends AbstractORMFilterType
{
    /**
     * @param string       $uniqueId The unique identifier
     * @param array<mixed> $data
     *
     * @throws BadRequestException
     */
    public function bindRequest(Request $request, array &$data, string $uniqueId): void
    {
        $data['value'] = $request->query->get('filter_value_' . $uniqueId);
    }

    /**
     * @param string       $uniqueId The unique identifier
     * @param array<mixed> $data
     */
    public function apply(array $data, string $uniqueId): void
    {
        if (isset($data['value'])) {
            $colName = false === stripos($this->columnName, '.') ? $this->getAlias() . $this->columnName : $this->columnName;
            if (in_array($data['value'], ['true', 'false'], true)) {
                $this->queryBuilder->andWhere($this->queryBuilder->expr()->eq($colName, $data['value']));
            }
        }
    }

    public function getTemplate(): string
    {
        return '@HgabkaUtils/FilterType/booleanFilter.html.twig';
    }
}
