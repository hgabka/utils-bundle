<?php

namespace Hgabka\UtilsBundle\Helper\Menu;

/**
 * A MenuItem is part of the menu in the admin interface, this will be build by the {@link MenuBuilder}.
 */
class MenuItem
{
    /**
     * @var MenuBuilder
     */
    private $menu;

    /**
     * @var string
     */
    private $uniqueId;

    /**
     * @var string
     */
    private $label;

    /**
     * @var string
     */
    private $role;

    /**
     * @var MenuItem
     */
    private $parent;

    /**
     * @var string
     */
    private $route;

    /**
     * @var array
     */
    private $routeParams = [];

    /**
     * @var bool
     */
    private $active = false;

    /**
     * @var bool
     */
    private $offline = false;

    /**
     * @var bool
     */
    private $folder = false;

    /**
     * @var MenuItem[]
     */
    private $children;

    /**
     * @var array
     */
    private $attributes = [];

    /**
     * @var bool
     */
    private $appearInNavigation = true;

    /**
     * @var int
     */
    private $weight = -50;

    /**
     * Construct the MenuItem.
     */
    public function __construct(MenuBuilder $menu)
    {
        $this->menu = $menu;
    }

    /**
     * Get menu builder.
     *
     * @return MenuBuilder
     */
    public function getMenu(): MenuBuilder
    {
        return $this->menu;
    }

    /**
     * Get unique Id.
     *
     * @return string|null
     */
    public function getUniqueId(): ?string
    {
        return $this->uniqueId;
    }

    /**
     * Set unique id.
     *
     * @param string $uniqueId
     *
     * @return MenuItem
     */
    public function setUniqueId(?string $uniqueId): MenuItem
    {
        $this->uniqueId = $uniqueId;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->label;
    }

    /**
     * @param string $label
     *
     * @return MenuItem
     */
    public function setLabel(?string $label): MenuItem
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Get role.
     *
     * @return string|null
     */
    public function getRole(): ?string
    {
        return $this->role;
    }

    /**
     * Set role.
     *
     * @param string $role
     *
     * @return MenuItem
     */
    public function setRole(?string $role): MenuItem
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Get parent menu item.
     *
     * @return null|MenuItem
     */
    public function getParent(): ?MenuItem
    {
        return $this->parent;
    }

    /**
     * Set parent menu item.
     *
     * @param null|MenuItem $parent
     *
     * @return MenuItem
     */
    public function setParent(?self $parent = null): MenuItem
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * Get route for menu item.
     *
     * @return string|null
     */
    public function getRoute(): ?string
    {
        return $this->route;
    }

    /**
     * Set route and parameters for menu item.
     *
     * @param string $route  The route
     * @param array  $params The route parameters
     *
     * @return MenuItem
     */
    public function setRoute(string $route, array $params = []): MenuItem
    {
        $this->route = $route;
        $this->routeParams = $params;

        return $this;
    }

    /**
     * Get route parameters for menu item.
     *
     * @return array
     */
    public function getRouteParams(): array
    {
        return $this->routeParams;
    }

    /**
     * Set route parameters.
     *
     * @return MenuItem
     */
    public function setRouteParams(array $routeParams = []): MenuItem
    {
        $this->routeParams = $routeParams;

        return $this;
    }

    /**
     * Get children of current menu item.
     *
     * @return MenuItem[]|null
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
     * @return MenuItem
     */
    public function setChildren(array $children = []): MenuItem
    {
        $this->children = $children;

        return $this;
    }

    /**
     * Get children of current menu item that have the appearInNavigation flag set.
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
     * @param array $attributes
     *
     * @return MenuItem
     */
    public function addAttributes(array $attributes): MenuItem
    {
        $this->attributes = array_merge($this->attributes, $attributes);

        return $this;
    }

    /**
     * Get attributes.
     *
     * @return array
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Get menu item active state.
     *
     * @return bool
     */
    public function getActive(): bool
    {
        return $this->active;
    }

    /**
     * Set menu item active state.
     *
     * @param bool $active
     *
     * @return MenuItem
     */
    public function setActive(?bool $active): MenuItem
    {
        $this->active = $active;

        return $this;
    }

    /**
     * Get menu item offline state.
     *
     * @return bool
     */
    public function getOffline(): bool
    {
        return $this->offline;
    }

    /**
     * Set menu item offline state.
     *
     * @param bool $offline
     *
     * @return MenuItem
     */
    public function setOffline(?bool $offline): MenuItem
    {
        $this->offline = $offline;

        return $this;
    }

    /**
     * Get menu item folder state.
     *
     * @return bool
     */
    public function getFolder(): bool
    {
        return $this->folder;
    }

    /**
     * Set menu item folder state.
     *
     * @param bool $folder
     *
     * @return MenuItem
     */
    public function setFolder(?bool $folder): MenuItem
    {
        $this->folder = $folder;

        return $this;
    }

    /**
     * Get appearInNavigation flag.
     *
     * @return bool
     */
    public function getAppearInNavigation(): bool
    {
        return $this->appearInNavigation;
    }

    /**
     * Set appearInNavigation flag.
     *
     * @param bool $appearInNavigation
     *
     * @return MenuItem
     */
    public function setAppearInNavigation(?bool $appearInNavigation): MenuItem
    {
        $this->appearInNavigation = $appearInNavigation;

        return $this;
    }

    /**
     * Get weight.
     *
     * @return int
     */
    public function getWeight(): int
    {
        return $this->weight;
    }

    /**
     * Set weight.
     *
     * @param int $weight
     *
     * @return MenuItem
     */
    public function setWeight(?int $weight): MenuItem
    {
        $this->weight = $weight;

        return $this;
    }
}
