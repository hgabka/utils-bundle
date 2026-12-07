<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType;

use Symfony\Component\HttpFoundation\Request;

/**
 * FilterTypeInterface.
 */
interface FilterTypeInterface
{
    /**
     * @param Request $request  The request
     * @param array   &$data    The data
     * @param string  $uniqueId The unique identifier
     */
    public function bindRequest(Request $request, array &$data, $uniqueId): void;

    /**
     * @param array  $data     Data
     * @param string $uniqueId The identifier
     */
    public function apply(array $data, $uniqueId): void;

    /**
     * @return string
     */
    public function getTemplate(): string;
}
