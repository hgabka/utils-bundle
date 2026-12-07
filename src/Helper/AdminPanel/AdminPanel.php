<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

use function call_user_func_array;

class AdminPanel
{
    /**
     * @var AdminPanelAdaptorInterface[]
     */
    private array $adaptors = [];

    /**
     * @var AdminPanelAdaptorInterface[]
     */
    private $sorted = [];

    /**
     * @var AdminPanelActionInterface[]
     */
    private ?array $actions = null;

    /**
     * Add admin panel adaptor.
     *
     * @param mixed $priority
     */
    public function addAdminPanelAdaptor(AdminPanelAdaptorInterface $adaptor, $priority = 0): void
    {
        $this->adaptors[$priority][] = $adaptor;
        unset($this->sorted);
    }

    /**
     * Return current admin panel actions.
     */
    public function getAdminPanelActions()
    {
        if (!$this->actions) {
            $this->actions = [];
            $adaptors = $this->getAdaptors();
            foreach ($adaptors as $adaptor) {
                $this->actions = array_merge($this->actions, $adaptor->getAdminPanelActions());
            }
        }

        return $this->actions;
    }

    /**
     * Get adaptors sorted by priority.
     *
     * @return \Hgabka\AdminBundle\Helper\AdminPanel\AdminPanelAdaptorInterface[]
     */
    private function getAdaptors()
    {
        if (!isset($this->sorted)) {
            $this->sortAdaptors();
        }

        return $this->sorted;
    }

    /**
     * Sorts the internal list of adaptors by priority.
     */
    private function sortAdaptors(): void
    {
        $this->sorted = [];

        if (isset($this->adaptors)) {
            krsort($this->adaptors);
            $this->sorted = call_user_func_array('array_merge', $this->adaptors);
        }
    }
}
