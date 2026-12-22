<?php

namespace Hgabka\UtilsBundle\Twig;

use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Polyfill\Intl\Icu\Exception\MethodNotImplementedException;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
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
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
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
     * @throws ParameterNotFoundException
     *
     * @return array<mixed>
     */
    public function getLocales(): array
    {
        return $this->hgabkaUtils->getAvailableLocales();
    }

    /**
     * @throws ParameterNotFoundException
     *
     * @return array<mixed>
     */
    public function getBackendLocales(): array
    {
        return $this->hgabkaUtils->getAvailableLocales();
    }

    /**
     * @throws MethodNotImplementedException
     * @throws ParameterNotFoundException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function getLocaleDisplayName(?string $culture, ?string $locale = null): string|false
    {
        return $this->hgabkaUtils->getIntlLocale($culture, $locale);
    }
}
