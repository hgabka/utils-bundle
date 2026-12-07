<?php

namespace Hgabka\UtilsBundle\Helper\Menu;

/**
 * A MenuItem which represents an item in the top menu.
 */
class TopMenuItem extends MenuItem
{
    /**
     * @var bool
     */
    private $appearInSidebar = false;

    /**
     * @param bool $appearInSidebar
     *
     * @return TopMenuItem
     */
    public function setAppearInSidebar(?bool $appearInSidebar): static
    {
        $this->appearInSidebar = $appearInSidebar;

        return $this;
    }

    /**
     * @return bool
     */
    public function getAppearInSidebar(): bool
    {
        return $this->appearInSidebar;
    }
}
