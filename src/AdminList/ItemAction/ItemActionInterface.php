<?php

namespace Hgabka\UtilsBundle\AdminList\ItemAction;

/**
 * An item action can be used to configure custom actions on a listed item.
 */
interface ItemActionInterface
{
    /**
     * @param mixed $item
     *
     * @return array
     */
    public function getUrlFor($item): ?string;

    /**
     * @param mixed $item
     *
     * @return string
     */
    public function getLabelFor($item): ?string;

    /**
     * @param mixed $item
     *
     * @return string
     */
    public function getIconFor($item): ?string;

    /**
     * @return string
     */
    public function getTemplate(): ?string;
}
