<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

class AdminPanelAction implements AdminPanelActionInterface
{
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
        private array $url,
        $label,
        $icon = null,
        $template = null,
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
