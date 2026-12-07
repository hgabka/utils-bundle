<?php

namespace Hgabka\UtilsBundle\AdminList\ListAction;

/**
 * A list action can be used to configure actions which can be executed on the whole list.
 */
interface ListActionInterface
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
    public function getTemplate(): ?string;
}
