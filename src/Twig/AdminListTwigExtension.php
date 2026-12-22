<?php

namespace Hgabka\UtilsBundle\Twig;

use Hgabka\UtilsBundle\AdminList\AdminList;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * AdminListTwigExtension.
 */
class AdminListTwigExtension extends AbstractExtension
{
    public function __construct(protected ContainerInterface $container)
    {
    }

    /**
     * Returns a list of functions to add to the existing list.
     *
     * @return array<mixed> An array of functions
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('adminlist_widget', $this->renderWidget(...), ['needs_environment' => true, 'is_safe' => ['html']]),
            new TwigFunction('supported_export_extensions', $this->getSupportedExtensions(...)),
        ];
    }

    /**
     * Renders the HTML for a given view.
     *
     * Example usage in Twig:
     *
     *     {{ form_widget(view) }}
     *
     * You can pass options during the call:
     *
     *     {{ form_widget(view, {'attr': {'class': 'foo'}}) }}
     *
     *     {{ form_widget(view, {'separator': '+++++'}) }}
     *
     * @param AdminList            $view      The view to render
     * @param string               $basepath  The base path
     * @param array<string, mixed> $urlparams Additional url params
     * @param array<string, mixed> $addparams Add params
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     *
     * @return string The html markup
     */
    public function renderWidget(Environment $env, AdminList $view, string $basepath, array $urlparams = [], array $addparams = []): string
    {
        $template = $env->load('@HgabkaUtils/AdminListTwigExtension/widget.html.twig');

        $filterBuilder = $view->getFilterBuilder();

        return $template->render([
            'filter' => $filterBuilder,
            'basepath' => $basepath,
            'addparams' => $addparams,
            'extraparams' => $urlparams,
            'adminlist' => $view,
        ]);
    }

    /**
     * @return list<string> the formats of the export writers
     */
    public function getSupportedExtensions(): array
    {
        return ['csv', 'xlsx', 'xml'];
    }
}
