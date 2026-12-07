<?php

namespace Hgabka\UtilsBundle\Helper\Menu;

/**
 * A MenuItem which represents an item in the top menu.
 */
class TopMenuItem extends MenuItem
{
    private ?bool $appearInSidebar = false;

    /**
     * @return TopMenuItem
     */
    public function setAppearInSidebar(?bool $appearInSidebar): static
    {
        $this->appearInSidebar = $appearInSidebar;

        return $this;
    }

    public function getAppearInSidebar(): bool
    {
        return $this->appearInSidebar;
    }
}
