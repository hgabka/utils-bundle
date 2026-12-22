<?php

namespace Hgabka\UtilsBundle\Helper\Menu;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The MenuBuilder will build the top menu and the side menu of the admin interface.
 */
class MenuBuilder
{
    /**
     * @var array<int, MenuAdaptorInterface[]> the adaptors by priority
     */
    private array $adaptors = [];

    /**
     * @var null|MenuAdaptorInterface[] the adaptors ordered by priority, null until they are needed (or after a new one is added)
     */
    private ?array $sorted = null;

    /**
     * @var TopMenuItem[]
     */
    /** @var null|array<MenuItem> */
    private ?array $topMenuItems = null;

    private ?MenuItem $currentCache = null;

    /**
     * Constructor.
     */
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    /**
     * Add menu adaptor.
     */
    public function addAdaptMenu(MenuAdaptorInterface $adaptor, int $priority = 0): void
    {
        $this->adaptors[$priority][] = $adaptor;
        $this->sorted = null;
    }

    /**
     * Get current menu item.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getCurrent(): ?MenuItem
    {
        if (null !== $this->currentCache) {
            return $this->currentCache;
        }
        $active = null;
        do {
            $children = $this->getChildren($active);
            $foundActiveChild = false;
            foreach ($children as $child) {
                if ($child->getActive()) {
                    $foundActiveChild = true;
                    $active = $child;

                    break;
                }
            }
        } while ($foundActiveChild);
        $this->currentCache = $active;

        return $active;
    }

    /**
     * Get breadcrumb path for current menu item.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return MenuItem[]
     */
    public function getBreadCrumb(): array
    {
        $result = [];
        $current = $this->getCurrent();
        while (null !== $current) {
            array_unshift($result, $current);
            $current = $current->getParent();
        }

        return $result;
    }

    /**
     * Get top parent menu of current menu item.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getLowestTopChild(): ?TopMenuItem
    {
        $current = $this->getCurrent();
        while (null !== $current) {
            if ($current instanceof TopMenuItem) {
                return $current;
            }
            $current = $current->getParent();
        }

        return null;
    }

    /**
     * Get all top menu items.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return MenuItem[]
     */
    public function getTopChildren(): array
    {
        return $this->topMenuItems ??= $this->collectChildren(null);
    }

    /**
     * Get immediate children of the specified menu item.
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return MenuItem[]
     */
    public function getChildren(?MenuItem $parent = null): array
    {
        return null === $parent ? $this->getTopChildren() : $this->collectChildren($parent);
    }

    /**
     * Asks every adaptor (by priority) for the children of the parent (null: the top menu items).
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return MenuItem[]
     */
    private function collectChildren(?MenuItem $parent): array
    {
        $requestStack = $this->container->get('request_stack');
        $request = $requestStack instanceof RequestStack ? $requestStack->getCurrentRequest() : null;
        $children = [];
        foreach ($this->getAdaptors() as $menuAdaptor) {
            $menuAdaptor->adaptChildren($this, $children, $parent, $request);
        }

        return $children;
    }

    /**
     * The adaptors ordered by priority (the higher the priority, the earlier).
     *
     * @return MenuAdaptorInterface[]
     */
    private function getAdaptors(): array
    {
        if (null === $this->sorted) {
            krsort($this->adaptors);
            $this->sorted = array_merge(...$this->adaptors);
        }

        return $this->sorted;
    }
}
