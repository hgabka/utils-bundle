<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

class AdminPanelAction implements AdminPanelActionInterface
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
     * @var string
     */
    private $template = '@HgabkaUtils/AdminPanel/_admin_panel_action.html.twig';

    /**
     * @param array  $url      The url path and parameters
     * @param string $label    The label
     * @param string $icon     The icon
     * @param string $template The template
     */
    public function __construct(
        array $url,
        $label,
        $icon = null,
        $template = null
    ) {
        $this->url = $url;
        $this->icon = $icon;
        $this->label = $label;
        if (!empty($template)) {
            $this->template = $template;
        }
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
     * @return string
     */
    public function getTemplate(): string
    {
        return $this->template;
    }
}
