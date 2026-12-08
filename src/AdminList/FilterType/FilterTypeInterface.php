<?php

namespace Hgabka\UtilsBundle\AdminList\FilterType;

use Symfony\Component\HttpFoundation\Request;

/**
 * FilterTypeInterface.
 */
interface FilterTypeInterface
{
    /**
     * @param string  $uniqueId The unique identifier
     */
    public function bindRequest(Request $request, array &$data, string $uniqueId): void;

    /**
     * @param string $uniqueId The identifier
     */
    public function apply(array $data, string $uniqueId): void;

    public function getTemplate(): string;
}
