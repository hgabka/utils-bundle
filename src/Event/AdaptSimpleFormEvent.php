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
    protected ?string $formType = null;

    protected ?TabPane $tabPane = null;

    /** @var mixed */
    protected mixed $data = null;

    /** @var array<mixed> */
    protected array $options = [];

    /**
     * @param mixed                $data
     * @param array<string, mixed> $options
     */
    public function __construct(
        protected Request $request,
        string $formType,
        mixed $data,
        array $options = [],
    ) {
        $this->formType = $formType;
        $this->data = $data;
        $this->options = $options;
    }

    public function getTabPane(): ?TabPane
    {
        return $this->tabPane;
    }

    public function setTabPane(TabPane $tabPane): void
    {
        $this->tabPane = $tabPane;
    }

    public function getRequest(): Request
    {
        return $this->request;
    }

    public function setRequest(Request $request): void
    {
        $this->request = $request;
    }

    public function getFormType(): ?string
    {
        return $this->formType;
    }

    public function setFormType(?string $type): void
    {
        $this->formType = $type;
    }

    /**
     * @return mixed
     */
    public function getData(): mixed
    {
        return $this->data;
    }

    /**
     * @param mixed $data
     */
    public function setData(mixed $data): void
    {
        $this->data = $data;
    }

    /**
     * @return array<mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function setOptions(array $options): void
    {
        $this->options = $options;
    }
}
