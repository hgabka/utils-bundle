<?php

namespace Hgabka\UtilsBundle\Breadcrumb;

class Breadcrumb
{
    public const string LABEL_PREFIX = 'breadcrumb.';
    public const string LABEL_SUFFIX = '';

    /** @var mixed */
    protected $route;

    /** @var mixed */
    protected $routeParams;

    /** @var mixed */
    protected $label;

    /** @var array<mixed> */
    protected ?array $i18nParams = null;

    protected bool $forceLink = false;

    /**
     * @param array<string, mixed> $i18nParams
     * @param mixed                $route
     * @param array<string, mixed> $routeParams
     */
    public function __construct($route, array $routeParams = [], ?string $label = null, array $i18nParams = [])
    {
        $this->setRoute($route);
        $this->setRouteParams($routeParams);
        $this->setLabel($label);
        $this->setI18nParams($i18nParams);
    }

    /**
     * @return mixed
     */
    public function getRoute()
    {
        return $this->route;
    }

    /**
     * @param mixed $route
     */
    public function setRoute($route): static
    {
        $this->route = $route ?? null;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getRouteParams()
    {
        return $this->routeParams;
    }

    /**
     * @param mixed $routeParams
     */
    public function setRouteParams($routeParams): static
    {
        $this->routeParams = $routeParams;

        return $this;
    }

    /**
     * @return mixed
     */
    public function getLabel()
    {
        return $this->label;
    }

    /**
     * @param mixed $label
     */
    public function setLabel($label): static
    {
        if (empty($label)) {
            $label = static::LABEL_PREFIX . $this->getRoute() . static::LABEL_SUFFIX;
        }

        $this->label = $label;

        return $this;
    }

    /**
     * @return array<mixed>
     */
    public function getI18nParams(): ?array
    {
        return $this->i18nParams;
    }

    /**
     * @param array<string, mixed> $i18nParams
     */
    public function setI18nParams(array $i18nParams): static
    {
        $this->i18nParams = $i18nParams;

        return $this;
    }

    public function isForceLink(): bool
    {
        return $this->forceLink;
    }

    public function setForceLink(bool $forceLink): static
    {
        $this->forceLink = $forceLink;

        return $this;
    }
}
