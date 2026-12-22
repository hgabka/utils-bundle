<?php

namespace Hgabka\UtilsBundle\Form\Type;

use Stringable;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

use function is_string;

class StaticControlType extends AbstractType
{
    public function __construct(private readonly Environment $templating)
    {
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'required' => false,
            'disabled' => true,
            'html' => false,
            'template' => false,
            'template_vars' => [],
            'format' => '%s',
            'date_format' => null,
        ]);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['is_html'] = !empty($options['html']) || !empty($options['template']);
    }

    /**
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $value = is_string($view->vars['value']) || $view->vars['value'] instanceof Stringable ? (string) $view->vars['value'] : '';
        if (!empty($options['template'])) {
            $val = $this->templating->render($options['template'], array_merge([
                'value' => $value,
                'options' => $options,
            ], $options['template_vars']));
        } else {
            $val = !empty($options['html']) ? str_replace('%value%', $value, $options['html']) : $value;
        }
        // the value is always converted to string above, so it can not be a date here
        $val = sprintf($options['format'], $val);

        $view->vars['is_date'] = false;
        $view->vars['date_format'] = $options['date_format'];
        $view->vars['value'] = $val;
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'hgabka_plain';
    }
}
