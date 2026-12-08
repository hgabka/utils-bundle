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
     * @param callable $routerGenerator the generator used to generate the url of an item, when generating the item will
     *                                  be provided
     * @param string   $icon            The icon
     * @param string   $label           The label
     * @param string   $template        The template
     */
    public function __construct($routerGenerator, string $icon, string $label, ?string $template = null)
    {
        $this->routerGenerator = $routerGenerator;
        $this->icon = $icon;
        $this->label = $label;
        $this->template = $template;
    }

    public function getUrlFor($item): ?string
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
