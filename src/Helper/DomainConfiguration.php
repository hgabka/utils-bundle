<?php

namespace Hgabka\UtilsBundle\Helper;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Class DomainConfiguration.
 *
 * Default (single domain) configuration handling
 */
class DomainConfiguration implements DomainConfigurationInterface
{
    /** @var ContainerInterface */
    protected $container;

    /** @var bool */
    protected $multiLanguage;

    /** @var array */
    protected $requiredLocales;

    /** @var string */
    protected $defaultLocale;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
        $this->multiLanguage = $this->container->getParameter(
            'multilanguage'
        );
        $this->defaultLocale = $this->container->getParameter(
            'defaultlocale'
        );
        $this->requiredLocales = explode(
            '|',
            $this->container->getParameter('requiredlocales')
        );
    }

    /**
     * @return string
     */
    public function getHost(): string
    {
        $request = $this->getMasterRequest();
        $host = null === $request ? '' : $request->getHost();

        return $host;
    }

    /**
     * @return array
     */
    public function getHosts(): array
    {
        return [$this->getHost()];
    }

    /**
     * @return string|null
     */
    public function getDefaultLocale(): ?string
    {
        return $this->defaultLocale;
    }

    /**
     * @param null|string $host
     *
     * @return bool|null
     */
    public function isMultiLanguage($host = null): ?bool
    {
        return $this->multiLanguage;
    }

    /**
     * @param null|string $host
     *
     * @return array|null
     */
    public function getFrontendLocales($host = null): ?array
    {
        return $this->requiredLocales;
    }

    /**
     * @param null|string $host
     *
     * @return array|null
     */
    public function getBackendLocales($host = null): ?array
    {
        return $this->requiredLocales;
    }

    /**
     * @return bool
     */
    public function isMultiDomainHost(): bool
    {
        return false;
    }

    /**
     * @param null|string $host
     */
    public function getRootNode($host = null): null
    {
        return null;
    }

    /**
     * @return array
     */
    public function getExtraData(): array
    {
        return [];
    }

    /**
     * @return array
     */
    public function getLocalesExtraData(): array
    {
        return [];
    }

    /**
     * @return array
     */
    public function getFullHostConfig(): array
    {
        return [];
    }

    /**
     * @param null|string $host
     */
    public function getFullHost($host = null): null
    {
        return null;
    }

    /**
     * @param int $id
     */
    public function getFullHostById($id): null
    {
        return null;
    }

    public function getHostSwitched(): null
    {
        return null;
    }

    /**
     * @param null|string $host
     */
    public function getHostBaseUrl($host = null): null
    {
        return null;
    }

    /**
     * @return null|\Symfony\Component\HttpFoundation\Request
     */
    protected function getMasterRequest(): ?\Symfony\Component\HttpFoundation\Request
    {
        /** @var RequestStack $requestStack */
        $requestStack = $this->container->get('request_stack');

        return $requestStack->getMainRequest();
    }
}
