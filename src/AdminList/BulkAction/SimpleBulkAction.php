<?php

namespace Hgabka\UtilsBundle\AdminList\BulkAction;

/**
 * The simple bulk action is a default implementation of the bulk action interface, this can be used
 * in very simple use cases.
 */
class SimpleBulkAction implements BulkActionInterface
{
    private ?string $icon = null;

    private ?string $label = null;

    private ?string $template = null;

    /**
     * @param array<mixed> $url The url path and parameters
     */
    public function __construct(
        private array $url,
        string $label,
        ?string $icon = null,
        ?string $template = null,
    ) {
        $this->icon = $icon;
        $this->label = $label;
        $this->template = $template;
    }

    /**
     * @return array<mixed>
     */
    public function getUrl(): array
    {
        return $this->url;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }
}
