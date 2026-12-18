<?php

namespace Hgabka\UtilsBundle\Twig;

use Hgabka\UtilsBundle\Helper\Menu\MenuBuilder;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SidebarTwigExtension extends AbstractExtension
{
    public const string HIDE_SIDEBAR_INTERFACE = 'Hgabka\\NodeBundle\\Entity\\HideSidebarInNodeEditInterface';

    /**
     * Get Twig functions defined in this extension.
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hideSidebarInNodeEditAdmin', $this->hideSidebarInNodeEditAdmin(...)),
        ];
    }

    /**
     * Return the admin menu MenuBuilder.
     *
     * @param mixed $node
     */
    public function hideSidebarInNodeEditAdmin(mixed $node): bool
    {
        // the interface belongs to the node bundle (it is optional)
        $interface = self::HIDE_SIDEBAR_INTERFACE;

        return interface_exists($interface) && $node instanceof $interface;
    }
}
