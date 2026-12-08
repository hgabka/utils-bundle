<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

class AdminPanelAction implements AdminPanelActionInterface
{
    private ?string $icon = null;

    private ?string $label = null;

    private string $template = '@HgabkaUtils/AdminPanel/_admin_panel_action.html.twig';

    /**
     * @param array  $url      The url path and parameters
     * @param string $label    The label
     * @param string $icon     The icon
     * @param string $template The template
     */
    public function __construct(
        private array $url,
        string $label,
        ?string $icon = null,
        ?string $template = null,
    ) {
        $this->icon = $icon;
        $this->label = $label;
        if (!empty($template)) {
            $this->template = $template;
        }
    }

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

    public function getTemplate(): string
    {
        return $this->template;
    }
}
