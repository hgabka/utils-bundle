<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

interface AdminPanelActionInterface
{
    /**
     * @return array<mixed>
     */
    public function getUrl(): array;

    public function getLabel(): ?string;

    public function getIcon(): ?string;

    public function getTemplate(): string;
}
