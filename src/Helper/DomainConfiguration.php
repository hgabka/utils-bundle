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
    /** @var bool */
    protected $multiLanguage;

    protected ?array $requiredLocales = null;

    /** @var string */
    protected $defaultLocale;

    public function __construct(protected ContainerInterface $container)
    {
        $this->multiLanguage = $this->container->getParameter(
            'multilanguage',
        );
        $this->defaultLocale = $this->container->getParameter(
            'defaultlocale',
        );
        $this->requiredLocales = explode(
            '|',
            $this->container->getParameter('requiredlocales'),
        );
    }

    public function getHost(): string
    {
        $request = $this->getMasterRequest();
        $host = null === $request ? '' : $request->getHost();

        return $host;
    }

    public function getHosts(): array
    {
        return [$this->getHost()];
    }

    public function getDefaultLocale(): ?string
    {
        return $this->defaultLocale;
    }

    public function isMultiLanguage(?string $host = null): ?bool
    {
        return $this->multiLanguage;
    }

    public function getFrontendLocales(?string $host = null): ?array
    {
        return $this->requiredLocales;
    }

    public function getBackendLocales(?string $host = null): ?array
    {
        return $this->requiredLocales;
    }

    public function isMultiDomainHost(): bool
    {
        return false;
    }

    public function getRootNode(?string $host = null): null
    {
        return null;
    }

    public function getExtraData(): array
    {
        return [];
    }

    public function getLocalesExtraData(): array
    {
        return [];
    }

    public function getFullHostConfig(): array
    {
        return [];
    }

    public function getFullHost(?string $host = null): null
    {
        return null;
    }

    public function getFullHostById(int $id): null
    {
        return null;
    }

    public function getHostSwitched(): null
    {
        return null;
    }

    public function getHostBaseUrl(?string $host = null): null
    {
        return null;
    }

    protected function getMasterRequest(): ?\Symfony\Component\HttpFoundation\Request
    {
        /** @var RequestStack $requestStack */
        $requestStack = $this->container->get('request_stack');

        return $requestStack->getMainRequest();
    }
}
