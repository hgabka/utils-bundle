<?php

namespace Hgabka\UtilsBundle\Asset;

use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\WebpackEncoreBundle\Asset\EntrypointLookupCollection;
use Symfony\WebpackEncoreBundle\Asset\EntrypointLookupInterface;
use Symfony\WebpackEncoreBundle\Asset\IntegrityDataProviderInterface;
use Symfony\WebpackEncoreBundle\Asset\TagRenderer as BaseTagRenderer;
use Symfony\WebpackEncoreBundle\Event\RenderAssetTagEvent;
use TypeError;

use const E_USER_DEPRECATED;

// @phpstan-ignore class.extendsFinalByPhpDoc
class TagRenderer extends BaseTagRenderer
{
    private ?EntrypointLookupCollection $entrypointLookupCollection = null;

    /**
     * @param array<string, mixed> $defaultAttributes
     * @param array<string, mixed> $defaultLinkAttributes
     * @param array<string, mixed> $defaultScriptAttributes
     * @param mixed                $entrypointLookupCollection
     */
    public function __construct(// @phpstan-ignore constructor.unusedParameter
        mixed $entrypointLookupCollection,
        private Packages $packages,
        private array $defaultAttributes = [],
        array $defaultScriptAttributes = [],
        private array $defaultLinkAttributes = [],
        private ?EventDispatcherInterface $eventDispatcher = null,
    ) {
        if ($entrypointLookupCollection instanceof EntrypointLookupInterface) {
            @trigger_error(sprintf('The "$entrypointLookupCollection" argument in method "%s()" must be an instance of EntrypointLookupCollection.', __METHOD__), E_USER_DEPRECATED);

            $this->entrypointLookupCollection = new EntrypointLookupCollection(
                new ServiceLocator(['_default' => static function () use ($entrypointLookupCollection) {
                    return $entrypointLookupCollection;
                }]),
            );
        } elseif ($entrypointLookupCollection instanceof EntrypointLookupCollection) {
            $this->entrypointLookupCollection = $entrypointLookupCollection;
        } else {
            throw new TypeError('The "$entrypointLookupCollection" argument must be an instance of EntrypointLookupCollection.');
        }

        $this->reset();
    }

    /**
     * @param array<string, mixed> $extraAttributes
     */
    public function renderWebpackLinkTags(string $entryName, ?string $packageName = null, ?string $entrypointName = null, array $extraAttributes = []): string
    {
        $entrypointName = $entrypointName ?: '_default';
        $scriptTags = [];
        $entryPointLookup = $this->getEntrypointLookup($entrypointName);
        $integrityHashes = ($entryPointLookup instanceof IntegrityDataProviderInterface) ? $entryPointLookup->getIntegrityData() : [];

        foreach ($entryPointLookup->getCssFiles($entryName) as $filename) {
            $attributes = [];
            $attributes['rel'] = 'stylesheet';
            $attributes['href'] = $this->getAssetPath($filename, $packageName);
            $attributes = array_merge($attributes, $this->defaultAttributes, $this->defaultLinkAttributes, $extraAttributes);

            if (isset($integrityHashes[$filename])) {
                $attributes['integrity'] = $integrityHashes[$filename];
            }

            $event = new RenderAssetTagEvent(
                RenderAssetTagEvent::TYPE_LINK,
                $attributes['href'],
                $attributes,
            );
            if (null !== $this->eventDispatcher) {
                $this->eventDispatcher->dispatch($event);
            }
            $attributes = $event->getAttributes();
            $oldAttributes = $attributes;

            $attributes['rel'] = 'preload';
            $attributes['as'] = 'style';

            $scriptTags[] = sprintf(
                '<link %s>',
                $this->convertArrayToAttributes($attributes),
            );

            $scriptTags[] = sprintf(
                '<link %s>',
                $this->convertArrayToAttributes($oldAttributes),
            );
        }

        return implode('', $scriptTags);
    }

    private function getEntrypointLookup(string $buildName): EntrypointLookupInterface
    {
        return $this->entrypointLookupCollection->getEntrypointLookup($buildName);
    }

    private function getAssetPath(string $assetPath, ?string $packageName = null): string
    {
        return $this->packages->getUrl(
            $assetPath,
            $packageName,
        );
    }

    /**
     * @param array<string, mixed> $attributesMap
     */
    private function convertArrayToAttributes(array $attributesMap): string
    {
        return implode(' ', array_map(
            static function ($key, $value) {
                return sprintf('%s="%s"', $key, htmlentities($value));
            },
            array_keys($attributesMap),
            $attributesMap,
        ));
    }
}
