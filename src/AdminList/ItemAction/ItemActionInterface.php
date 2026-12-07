<?php

namespace Hgabka\UtilsBundle\AdminList\ItemAction;

/**
 * An item action can be used to configure custom actions on a listed item.
 */
interface ItemActionInterface
{
    /**
     * @return array
     */
    public function getUrlFor($item): ?string;

    public function getLabelFor($item): ?string;

    public function getIconFor($item): ?string;

    public function getTemplate(): ?string;
}
