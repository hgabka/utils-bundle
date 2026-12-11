<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

class AdminPanel
{
    /**
     * @var array<int, list<AdminPanelAdaptorInterface>> the adaptors by their priorities
     */
    private array $adaptors = [];

    /**
     * @var null|list<AdminPanelAdaptorInterface>
     */
    private ?array $sorted = null;

    /**
     * @var AdminPanelActionInterface[]
     */
    private ?array $actions = null;

    /**
     * Add admin panel adaptor.
     */
    public function addAdminPanelAdaptor(AdminPanelAdaptorInterface $adaptor, int $priority = 0): void
    {
        $this->adaptors[$priority][] = $adaptor;
        $this->sorted = null;
    }

    /**
     * Return current admin panel actions.
     *
     * @return AdminPanelActionInterface[]
     */
    public function getAdminPanelActions(): array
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
     * @return list<AdminPanelAdaptorInterface>
     */
    private function getAdaptors(): array
    {
        if (null === $this->sorted) {
            $this->sortAdaptors();
        }

        return $this->sorted ?? [];
    }

    /**
     * Sorts the internal list of adaptors by priority.
     */
    private function sortAdaptors(): void
    {
        krsort($this->adaptors);
        $this->sorted = [] === $this->adaptors ? [] : array_merge(...$this->adaptors);
    }
}
