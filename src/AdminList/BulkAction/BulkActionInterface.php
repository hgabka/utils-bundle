<?php

namespace Hgabka\UtilsBundle\AdminList\BulkAction;

/**
 * A bulk action can be used to configure actions which can be executed on a selection of list rows.
 */
interface BulkActionInterface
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
