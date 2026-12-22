<?php

namespace Hgabka\UtilsBundle\Twig;

use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionAdmin;
use Symfony\Component\Form\FormView;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * AdminPermissionsTwigExtension.
 */
class AdminPermissionsTwigExtension extends AbstractExtension
{
    /**
     * Returns a list of functions to add to the existing list.
     *
     * @return array<mixed> An array of functions
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('permissionsadmin_widget', $this->renderWidget(...), ['needs_environment' => true, 'is_safe' => ['html']]),
        ];
    }

    /**
     * Renders the permission admin widget.
     *
     * @param array<string, mixed> $parameters Extra parameters
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function renderWidget(Environment $env, PermissionAdmin $permissionAdmin, FormView $form, array $parameters = []): string
    {
        $template = $env->load('@HgabkaUtils/PermissionsAdminTwigExtension/widget.html.twig');

        return $template->render(array_merge([
            'form' => $form,
            'permissionadmin' => $permissionAdmin,
            'recursiveSupport' => true,
        ], $parameters));
    }
}
