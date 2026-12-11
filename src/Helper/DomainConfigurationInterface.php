<?php

namespace Hgabka\UtilsBundle\Helper;

interface DomainConfigurationInterface
{
    /**
     * Return the current host (or the current host override if using the MultiDomainBundle).
     */
    public function getHost(): string;

    /**
     * Return all known hosts.
     *
     * @return array<mixed>
     */
    public function getHosts(): array;

    /**
     * Get the default locale for the current host.
     */
    public function getDefaultLocale(): ?string;

    /**
     * Return if the current host or the host provided is multi language.
     */
    public function isMultiLanguage(?string $host = null): ?bool;

    /**
     * Return the frontend locales for the current host or the host provided.
     *
     * @return array<mixed>
     */
    public function getFrontendLocales(?string $host = null): ?array;

    /**
     * Return the backend locales for the current host or the host provided.
     *
     * @return array<mixed>
     */
    public function getBackendLocales(?string $host = null): ?array;

    /**
     * Return the root node for the current host (should always be null when the
     * root node does not exist OR you don't use the MultiDomainBundle).
     *
     * @return null|object the root node (an entity of the node bundle)
     */
    public function getRootNode(?string $host = null): mixed;

    /**
     * Return true if we found multi domain configuration for the current host.
     */
    public function isMultiDomainHost(): bool;

    /**
     * Return optional extra data for the current host from the multi domain
     * configuration. Returns an empty array if no data was defined...
     *
     * @return array<mixed>
     */
    public function getExtraData(): array;

    /**
     * Return optional extra locales data for the current host from the multi domain
     * configuration. Returns an empty array if no data was defined...
     *
     * @return array<mixed>
     */
    public function getLocalesExtraData(): array;

    /**
     * Return the full host config.
     *
     * @return array<mixed>
     */
    public function getFullHostConfig(): array;

    /**
     * Return the full host.
     */
    public function getFullHost(?string $host = null): mixed;

    /**
     * Return the full host of a given id.
     */
    public function getFullHostById(int $id): mixed;

    /**
     * Return the host switched to from url chooser.
     */
    public function getHostSwitched(): mixed;

    /**
     * Return the host name with the protocol.
     */
    public function getHostBaseUrl(?string $host = null): mixed;
}
