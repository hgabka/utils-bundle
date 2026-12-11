<?php

namespace Hgabka\UtilsBundle\Helper\Menu;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

readonly class SimpleMenuAdaptor implements MenuAdaptorInterface
{
    /**
     * @param array<mixed> $menuItems
     */
    public function __construct(private AuthorizationCheckerInterface $authorizationChecker, private array $menuItems)
    {
    }

    /**
     * In this method you can add children for a specific parent, but also remove and change the already created
     * children.
     *
     * @param MenuBuilder   $menu      The MenuBuilder
     * @param MenuItem[]    &$children The current children
     * @param null|MenuItem $parent    The parent Menu item
     */
    public function adaptChildren(MenuBuilder $menu, array &$children, ?MenuItem $parent = null, ?Request $request = null): void
    {
        foreach ($this->menuItems as $item) {
            if (false === $this->parentMatches($parent, $item)) {
                continue;
            }

            if ($item['role'] && false === $this->authorizationChecker->isGranted($item['role'])) {
                continue;
            }

            $menuItem = new TopMenuItem($menu);
            $menuItem
                ->setRoute($item['route'], $item['params'])
                ->setLabel($item['label'])
                ->setUniqueId($item['route'])
                ->setParent($parent);

            if ($request && 0 === stripos($request->attributes->get('_route'), $menuItem->getRoute())) {
                $menuItem->setActive(true);
                $parent?->setActive(true);
            }

            $children[] = $menuItem;
        }
    }

    /**
     * @param array<mixed> $item
     */
    private function parentMatches(?MenuItem $parent, array $item): bool
    {
        if (null === $parent) {
            return null === $item['parent'];
        }

        return $item['parent'] === $parent->getRoute();
    }
}
