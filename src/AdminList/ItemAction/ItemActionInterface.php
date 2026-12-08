<?php

namespace Hgabka\UtilsBundle\AdminList\ItemAction;

/**
 * An item action can be used to configure custom actions on a listed item.
 */
interface ItemActionInterface
{
    /**
     * @return null|array{path: string, params: array<string, mixed>} the route of the action (the template makes the url of it)
     */
    public function getUrlFor($item): ?array;

    public function getLabelFor($item): ?string;

    public function getIconFor($item): ?string;

    public function getTemplate(): ?string;
}
