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
     * @return null|array{path: string, params: array<string, mixed>} the route of the action (the template makes the url of it)
     */
    public function getUrlFor(mixed $item): ?array;

    /**
     * @param mixed $item
     */
    public function getLabelFor(mixed $item): ?string;

    /**
     * @param mixed $item
     */
    public function getIconFor(mixed $item): ?string;

    public function getTemplate(): ?string;
}
