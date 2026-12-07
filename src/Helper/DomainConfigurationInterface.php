<?php

namespace Hgabka\UtilsBundle\Helper;

interface DomainConfigurationInterface
{
    /**
     * Return the current host (or the current host override if using the MultiDomainBundle).
     *
     * @return string
     */
    public function getHost(): string;

    /**
     * Return all known hosts.
     *
     * @return array
     */
    public function getHosts(): array;

    /**
     * Get the default locale for the current host.
     *
     * @return string
     */
    public function getDefaultLocale(): ?string;

    /**
     * Return if the current host or the host provided is multi language.
     *
     * @param null|string $host
     *
     * @return bool
     */
    public function isMultiLanguage($host = null): ?bool;

    /**
     * Return the frontend locales for the current host or the host provided.
     *
     * @param null|string $host
     *
     * @return array
     */
    public function getFrontendLocales($host = null): ?array;

    /**
     * Return the backend locales for the current host or the host provided.
     *
     * @param null|string $host
     *
     * @return array
     */
    public function getBackendLocales($host = null): ?array;

    /**
     * Return the root node for the current host (should always be null when the
     * root node does not exist OR you don't use the MultiDomainBundle).
     *
     * @param null|string $host
     *
     * @return null|\Kunstmaan\NodeBundle\Entity\Node
     */
    public function getRootNode($host = null): mixed;

    /**
     * Return true if we found multi domain configuration for the current host.
     *
     * @return bool
     */
    public function isMultiDomainHost(): bool;

    /**
     * Return optional extra data for the current host from the multi domain
     * configuration. Returns an empty array if no data was defined...
     *
     * @return mixed
     */
    public function getExtraData(): array;

    /**
     * Return optional extra locales data for the current host from the multi domain
     * configuration. Returns an empty array if no data was defined...
     *
     * @return mixed
     */
    public function getLocalesExtraData(): array;

    /**
     * Return the full host config.
     *
     * @return array
     */
    public function getFullHostConfig(): array;

    /**
     * Return the full host.
     *
     * @param null|string $host
     *
     * @return mixed
     */
    public function getFullHost($host = null): mixed;

    /**
     * Return the full host of a given id.
     *
     * @param int $id
     *
     * @return mixed
     */
    public function getFullHostById($id): mixed;

    /**
     * Return the host switched to from url chooser.
     *
     * @return mixed
     */
    public function getHostSwitched(): mixed;

    /**
     * Return the host name with the protocol.
     *
     * @param null|string $host
     *
     * @return mixed
     */
    public function getHostBaseUrl($host = null): mixed;
}
