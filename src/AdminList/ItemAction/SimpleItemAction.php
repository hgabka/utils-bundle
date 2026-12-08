<?php

namespace Hgabka\UtilsBundle\AdminList\ItemAction;

use function is_callable;

/**
 * The simple item action is a default implementation of the item action interface, this can be used
 * in very simple use cases.
 */
class SimpleItemAction implements ItemActionInterface
{
    /**
     * @var callable
     */
    private $routerGenerator;

    private ?string $icon = null;

    private ?string $label = null;

    private ?string $template = null;

    /**
     * @param callable $routerGenerator the generator of the route of an item (it gets the item and returns
     *                                  ['path' => route name, 'params' => route parameters])
     */
    public function __construct($routerGenerator, string $icon, string $label, ?string $template = null)
    {
        $this->routerGenerator = $routerGenerator;
        $this->icon = $icon;
        $this->label = $label;
        $this->template = $template;
    }

    public function getUrlFor($item): ?array
    {
        $routeGenerator = $this->routerGenerator;
        if (is_callable($routeGenerator)) {
            return $routeGenerator($item);
        }

        return null;
    }

    public function getIconFor($item): ?string
    {
        return $this->icon;
    }

    public function getLabelFor($item): ?string
    {
        return $this->label;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }
}
