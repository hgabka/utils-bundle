<?php

namespace Hgabka\UtilsBundle\Breadcrumb;

class Breadcrumb
{
    public const string LABEL_PREFIX = 'breadcrumb.';
    public const string LABEL_SUFFIX = '';

    protected $route;

    protected $routeParams;

    protected $label;

    protected ?array $i18nParams = null;

    protected bool $forceLink = false;

    public function __construct($route, array $routeParams = [], ?string $label = null, array $i18nParams = [])
    {
        $this->setRoute($route);
        $this->setRouteParams($routeParams);
        $this->setLabel($label);
        $this->setI18nParams($i18nParams);
    }

    public function getRoute()
    {
        return $this->route;
    }

    public function setRoute($route): static
    {
        $this->route = $route ?? null;

        return $this;
    }

    public function getRouteParams()
    {
        return $this->routeParams;
    }

    /**
     * @param mixed $routeParams
     *
     * @return Breadcrumb
     */
    public function setRouteParams($routeParams): static
    {
        $this->routeParams = $routeParams;

        return $this;
    }

    public function getLabel()
    {
        return $this->label;
    }

    public function setLabel($label): static
    {
        if (empty($label)) {
            $label = static::LABEL_PREFIX . $this->getRoute() . static::LABEL_SUFFIX;
        }

        $this->label = $label;

        return $this;
    }

    public function getI18nParams(): ?array
    {
        return $this->i18nParams;
    }

    /**
     * @return $this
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

    /**
     * @return Breadcrumb
     */
    public function setForceLink(bool $forceLink): static
    {
        $this->forceLink = $forceLink;

        return $this;
    }
}
