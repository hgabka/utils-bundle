<?php

namespace Hgabka\UtilsBundle\Twig;

use Hgabka\UtilsBundle\Helper\FormHelper;
use Symfony\Component\Form\FormView;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * FormToolsExtension.
 */
class FormToolsExtension extends AbstractExtension
{
    public function __construct(private FormHelper $formHelper)
    {
    }

    /**
     * Get Twig functions defined in this extension.
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('form_errors_recursive', $this->getErrorMessages(...)),
            new TwigFunction('form_has_errors_recursive', $this->hasErrorMessages(...)),
        ];
    }

    /**
     * Return if there are error messages.
     */
    public function hasErrorMessages(FormView $formView): bool
    {
        return $this->formHelper->hasRecursiveErrorMessages($formView);
    }

    /**
     * Get the error messages.
     *
     * @param array<mixed>|FormView $formViews The form views
     * @param array<mixed>          $errors
     *
     * @return array<mixed>
     */
    public function getErrorMessages(FormView|array $formViews, array &$errors = []): array
    {
        return $this->formHelper->getRecursiveErrorMessages($formViews, $errors);
    }
}
