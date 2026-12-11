<?php

namespace Hgabka\UtilsBundle\Twig;

use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * LocaleSwitcherTwigExtension.
 */
class LocaleSwitcherTwigExtension extends AbstractExtension
{
    public function __construct(private readonly HgabkaUtils $hgabkaUtils)
    {
    }

    /**
     * Get Twig functions defined in this extension.
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('localeswitcher_widget', $this->renderWidget(...), ['needs_environment' => true, 'is_safe' => ['html']]),
            new TwigFunction('get_locales', $this->getLocales(...)),
            new TwigFunction('get_backend_locales', $this->getBackendLocales(...)),
            new TwigFunction('locale_display_name', $this->getLocaleDisplayName(...)),
        ];
    }

    /**
     * Render locale switcher widget.
     *
     * @param array<string, mixed> $parameters The route parameters
     * @param array<mixed>         $locales
     */
    public function renderWidget(Environment $env, array $locales, string $route, array $parameters = []): string
    {
        $template = $env->load(
            '@HgabkaUtils/LocaleSwitcherTwigExtension/widget.html.twig'
        );

        return $template->render(
            array_merge(
                $parameters,
                [
                    'locales' => $locales,
                    'route' => $route,
                ]
            )
        );
    }

    /**
     * @return array<mixed>
     */
    public function getLocales(): array
    {
        return $this->hgabkaUtils->getAvailableLocales();
    }

    /**
     * @return array<mixed>
     */
    public function getBackendLocales(): array
    {
        return $this->hgabkaUtils->getAvailableLocales();
    }

    public function getLocaleDisplayName(?string $culture, ?string $locale = null): string|false
    {
        return $this->hgabkaUtils->getIntlLocale($culture, $locale);
    }
}
