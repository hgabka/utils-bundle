<?php

namespace Hgabka\UtilsBundle\AdminList\BulkAction;

/**
 * A bulk action can be used to configure actions which can be executed on a selection of list rows.
 */
interface BulkActionInterface
{
    /**
     * @return array<mixed>
     */
    public function getUrl(): array;

    public function getLabel(): ?string;

    public function getIcon(): ?string;

    public function getTemplate(): ?string;
}
