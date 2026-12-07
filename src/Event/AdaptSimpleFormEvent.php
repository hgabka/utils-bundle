<?php

namespace Hgabka\UtilsBundle\Event;

use Hgabka\UtilsBundle\Helper\FormWidgets\Tabs\TabPane;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Class AdaptSimpleFormEvent.
 */
class AdaptSimpleFormEvent extends Event
{
    /**
     * @var Request
     */
    protected $request;

    /**
     * @var string
     */
    protected $formType;

    /**
     * @var TabPane
     */
    protected $tabPane;

    /**
     * @var
     */
    protected $data;

    /**
     * @var array
     */
    protected $options = [];

    /**
     * @param string $formType
     * @param $data
     * @param mixed $options
     */
    public function __construct(Request $request, $formType, $data, $options = [])
    {
        $this->request = $request;
        $this->formType = $formType;
        $this->data = $data;
        $this->options = $options;
    }

    /**
     * @return TabPane|null
     */
    public function getTabPane(): ?TabPane
    {
        return $this->tabPane;
    }

    public function setTabPane(TabPane $tabPane): void
    {
        $this->tabPane = $tabPane;
    }

    /**
     * @return Request
     */
    public function getRequest(): Request
    {
        return $this->request;
    }

    public function setRequest(Request $request): void
    {
        $this->request = $request;
    }

    /**
     * @return string|null
     */
    public function getFormType(): ?string
    {
        return $this->formType;
    }

    /**
     * @param string $type
     */
    public function setFormType(?string $type): void
    {
        $this->formType = $type;
    }

    /**
     * @return mixed
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * @param $data
     */
    public function setData($data): void
    {
        $this->data = $data;
    }

    /**
     * @return array
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @param $options
     */
    public function setOptions($options): void
    {
        $this->options = $options;
    }
}
