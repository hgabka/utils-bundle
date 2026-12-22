<?php

namespace Hgabka\UtilsBundle\Helper;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Class DomainConfiguration.
 *
 * Default (single domain) configuration handling
 */
class DomainConfiguration implements DomainConfigurationInterface
{
    /** @var null|bool */
    protected mixed $multiLanguage = null;

    /** @var array<mixed> */
    protected ?array $requiredLocales = null;

    /** @var null|string */
    protected mixed $defaultLocale = null;

    /**
     * @throws ParameterNotFoundException
     */
    public function __construct(protected ContainerInterface $container)
    {
        $this->multiLanguage = (bool) $this->container->getParameter(
            'multilanguage',
        );
        $this->defaultLocale = $this->stringParam('defaultlocale');
        $this->requiredLocales = explode(
            '|',
            $this->stringParam('requiredlocales'),
        );
    }

    /**
     * @throws SuspiciousOperationException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getHost(): string
    {
        $request = $this->getMasterRequest();
        $host = null === $request ? '' : $request->getHost();

        return $host;
    }

    /**
     * @throws SuspiciousOperationException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return array<mixed>
     */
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

    /**
     * @return array<mixed>
     */
    public function getFrontendLocales(?string $host = null): ?array
    {
        return $this->requiredLocales;
    }

    /**
     * @return array<mixed>
     */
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

    /**
     * @return array<mixed>
     */
    public function getExtraData(): array
    {
        return [];
    }

    /**
     * @return array<mixed>
     */
    public function getLocalesExtraData(): array
    {
        return [];
    }

    /**
     * @return array<mixed>
     */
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

    /**
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    protected function getMasterRequest(): ?Request
    {
        /** @var RequestStack $requestStack */
        $requestStack = $this->container->get('request_stack');

        return $requestStack->getMainRequest();
    }

    /**
     * @throws ParameterNotFoundException
     */
    private function stringParam(string $name): string
    {
        /** @var string $value */
        $value = $this->container->getParameter($name);

        return $value;
    }
}
