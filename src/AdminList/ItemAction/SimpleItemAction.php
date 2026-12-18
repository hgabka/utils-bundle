<?php

namespace Hgabka\UtilsBundle\AdminList\ItemAction;

/**
 * The simple item action is a default implementation of the item action interface, this can be used
 * in very simple use cases.
 */
class SimpleItemAction implements ItemActionInterface
{
    /**
     * @var null|callable
     */
    private mixed $routerGenerator = null;

    private ?string $icon = null;

    private ?string $label = null;

    private ?string $template = null;

    /**
     * @param callable $routerGenerator the generator of the route of an item (it gets the item and returns
     *                                  ['path' => route name, 'params' => route parameters])
     */
    public function __construct(callable $routerGenerator, string $icon, string $label, ?string $template = null)
    {
        $this->routerGenerator = $routerGenerator;
        $this->icon = $icon;
        $this->label = $label;
        $this->template = $template;
    }

    /**
     * @param mixed $item
     */
    public function getUrlFor(mixed $item): ?array
    {
        return ($this->routerGenerator)($item);
    }

    /**
     * @param mixed $item
     */
    public function getIconFor(mixed $item): ?string
    {
        return $this->icon;
    }

    /**
     * @param mixed $item
     */
    public function getLabelFor(mixed $item): ?string
    {
        return $this->label;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }
}
