<?php

namespace Hgabka\UtilsBundle\AdminList\BulkAction;

/**
 * The simple bulk action is a default implementation of the bulk action interface, this can be used
 * in very simple use cases.
 */
class SimpleBulkAction implements BulkActionInterface
{
    /**
     * @var array
     */
    private $url;

    /**
     * @var string
     */
    private $icon;

    /**
     * @var string
     */
    private $label;

    /**
     * @var null|string
     */
    private $template;

    /**
     * @param array  $url      The url path and parameters
     * @param string $label    The label
     * @param string $icon     The icon
     * @param string $template The template
     */
    public function __construct(array $url, $label, $icon = null, $template = null)
    {
        $this->url = $url;
        $this->icon = $icon;
        $this->label = $label;
        $this->template = $template;
    }

    /**
     * @return array
     */
    public function getUrl(): array
    {
        return $this->url;
    }

    /**
     * @return string|null
     */
    public function getIcon(): ?string
    {
        return $this->icon;
    }

    /**
     * @return string|null
     */
    public function getLabel(): ?string
    {
        return $this->label;
    }

    /**
     * @return string|null
     */
    public function getTemplate(): ?string
    {
        return $this->template;
    }
}
