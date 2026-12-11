<?php

namespace Hgabka\UtilsBundle\AdminList\ListAction;

/**
 * A list action can be used to configure actions which can be executed on the whole list.
 */
interface ListActionInterface
{
    /**
     * @return array<mixed>
     */
    public function getUrl(): array;

    public function getLabel(): ?string;

    public function getIcon(): ?string;

    public function getTemplate(): ?string;
}
