<?php

namespace Hgabka\UtilsBundle\Helper;

use Symfony\Component\Form\FormView;
use Traversable;

use function is_array;
use function is_object;

/**
 * Helper class for forms.
 */
readonly class FormHelper
{
    /**
     * Return if there are error messages.
     */
    public function hasRecursiveErrorMessages(FormView $formView): bool
    {
        $errors = $formView->vars['errors'];

        if (is_object($errors) && $errors instanceof Traversable) {
            $errors = iterator_to_array($errors);
        }

        if (!empty($errors)) {
            return true;
        }

        return array_any($formView->children, fn (FormView $child): bool => $this->hasRecursiveErrorMessages($child));
    }

    /**
     * Get the error messages.
     *
     * @param array<mixed>|FormView $formViews The form views
     * @param array<mixed>          $errors
     *
     * @return array<mixed>
     */
    public function getRecursiveErrorMessages(FormView|array $formViews, array &$errors = []): array
    {
        if (is_array($formViews)) {
            foreach ($formViews as $formView) {
                $this->getRecursiveErrorMessages($formView, $errors);
            }
        } else {
            $viewErrors = $formViews->vars['errors'];

            if (is_object($viewErrors) && $viewErrors instanceof Traversable) {
                $viewErrors = iterator_to_array($viewErrors);
            }

            foreach ($viewErrors as $error) {
                $errors[] = $error;
            }
            if ($formViews->count()) {
                foreach ($formViews->children as $child) {
                    $this->getRecursiveErrorMessages($child, $errors);
                }
            }
        }

        return $errors;
    }
}
