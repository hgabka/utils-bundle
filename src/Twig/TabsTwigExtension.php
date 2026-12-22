<?php

namespace Hgabka\UtilsBundle\Twig;

use Hgabka\UtilsBundle\Helper\FormWidgets\Tabs\TabPane;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Extension to render tabs.
 */
class TabsTwigExtension extends AbstractExtension
{
    /**
     * Returns a list of functions to add to the existing list.
     *
     * @return array<mixed> An array of functions
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('tabs_widget', $this->renderWidget(...), ['needs_environment' => true, 'is_safe' => ['html']]),
        ];
    }

    /**
     * @param array<string, mixed> $options The extra options
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function renderWidget(Environment $env, TabPane $tabPane, array $options = [], string $template = '@HgabkaUtils/TabsTwigExtension/widget.html.twig'): string
    {
        $template = $env->load($template);

        return $template->render(array_merge($options, [
            'tabPane' => $tabPane,
        ]));
    }
}
