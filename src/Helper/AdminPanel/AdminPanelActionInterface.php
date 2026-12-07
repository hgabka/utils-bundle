<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

interface AdminPanelActionInterface
{
    /**
     * @return array
     */
    public function getUrl(): array;

    /**
     * @return string
     */
    public function getLabel(): ?string;

    /**
     * @return string
     */
    public function getIcon(): ?string;

    /**
     * @return string
     */
    public function getTemplate(): string;
}
