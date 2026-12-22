<?php

namespace Hgabka\UtilsBundle\Helper\Menu;

use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

/**
 * A MenuItem is part of the menu in the admin interface, this will be build by the {@link MenuBuilder}.
 */
class MenuItem
{
    private ?string $uniqueId = null;

    private ?string $label = null;

    private ?string $role = null;

    private ?MenuItem $parent = null;

    private ?string $route = null;

    /** @var array<mixed> */
    private array $routeParams = [];

    private ?bool $active = false;

    private ?bool $offline = false;

    private ?bool $folder = false;

    /**
     * @var MenuItem[]
     */
    private ?array $children = null;

    /** @var array<mixed> */
    private array $attributes = [];

    private ?bool $appearInNavigation = true;

    private ?int $weight = -50;

    /**
     * Construct the MenuItem.
     */
    public function __construct(private MenuBuilder $menu)
    {
    }

    /**
     * Get menu builder.
     */
    public function getMenu(): MenuBuilder
    {
        return $this->menu;
    }

    /**
     * Get unique Id.
     */
    public function getUniqueId(): ?string
    {
        return $this->uniqueId;
    }

    /**
     * Set unique id.
     */
    public function setUniqueId(?string $uniqueId): self
    {
        $this->uniqueId = $uniqueId;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Get role.
     */
    public function getRole(): ?string
    {
        return $this->role;
    }

    /**
     * Set role.
     */
    public function setRole(?string $role): self
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Get parent menu item.
     */
    public function getParent(): ?self
    {
        return $this->parent;
    }

    /**
     * Set parent menu item.
     */
    public function setParent(?self $parent = null): self
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * Get route for menu item.
     */
    public function getRoute(): ?string
    {
        return $this->route;
    }

    /**
     * Set route and parameters for menu item.
     *
     * @param array<string, mixed> $params The route parameters
     */
    public function setRoute(string $route, array $params = []): self
    {
        $this->route = $route;
        $this->routeParams = $params;

        return $this;
    }

    /**
     * Get route parameters for menu item.
     *
     * @return array<mixed>
     */
    public function getRouteParams(): array
    {
        return $this->routeParams;
    }

    /**
     * Set route parameters.
     *
     * @param array<string, mixed> $routeParams
     */
    public function setRouteParams(array $routeParams = []): self
    {
        $this->routeParams = $routeParams;

        return $this;
    }

    /**
     * Get children of current menu item.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return null|MenuItem[]
     */
    public function getChildren(): ?array
    {
        if (null === $this->children) {
            $this->children = $this->menu->getChildren($this);
        }

        return $this->children;
    }

    /**
     * Warning: the adaptChildren method on the menuadaptors will not be called anymore for this menuitem.
     *
     * @param array<mixed> $children
     */
    public function setChildren(array $children = []): self
    {
        $this->children = $children;

        return $this;
    }

    /**
     * Get children of current menu item that have the appearInNavigation flag set.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return MenuItem[]
     */
    public function getNavigationChildren(): array
    {
        $result = [];
        $children = $this->getChildren();
        foreach ($children as $child) {
            if ($child->getAppearInNavigation()) {
                $result[] = $child;
            }
        }

        return $result;
    }

    /**
     * Return top children of current menu item.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return TopMenuItem[]
     */
    public function getTopChildren(): array
    {
        $result = [];
        $children = $this->getChildren();
        foreach ($children as $child) {
            if ($child instanceof TopMenuItem) {
                $result[] = $child;
            }
        }

        return $result;
    }

    /**
     * Add attributes.
     *
     * @param array<string, mixed> $attributes
     */
    public function addAttributes(array $attributes): self
    {
        $this->attributes = array_merge($this->attributes, $attributes);

        return $this;
    }

    /**
     * Get attributes.
     *
     * @return array<mixed>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Get menu item active state.
     */
    public function getActive(): bool
    {
        return $this->active;
    }

    /**
     * Set menu item active state.
     */
    public function setActive(?bool $active): self
    {
        $this->active = $active;

        return $this;
    }

    /**
     * Get menu item offline state.
     */
    public function getOffline(): bool
    {
        return $this->offline;
    }

    /**
     * Set menu item offline state.
     */
    public function setOffline(?bool $offline): self
    {
        $this->offline = $offline;

        return $this;
    }

    /**
     * Get menu item folder state.
     */
    public function getFolder(): bool
    {
        return $this->folder;
    }

    /**
     * Set menu item folder state.
     */
    public function setFolder(?bool $folder): self
    {
        $this->folder = $folder;

        return $this;
    }

    /**
     * Get appearInNavigation flag.
     */
    public function getAppearInNavigation(): bool
    {
        return $this->appearInNavigation;
    }

    /**
     * Set appearInNavigation flag.
     */
    public function setAppearInNavigation(?bool $appearInNavigation): self
    {
        $this->appearInNavigation = $appearInNavigation;

        return $this;
    }

    /**
     * Get weight.
     */
    public function getWeight(): int
    {
        return $this->weight;
    }

    /**
     * Set weight.
     */
    public function setWeight(?int $weight): self
    {
        $this->weight = $weight;

        return $this;
    }
}
