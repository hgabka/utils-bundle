<?php

namespace Hgabka\UtilsBundle\Form\Type;

use DateTime;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DatepickerType extends AbstractType
{
    /** @var mixed */
    protected mixed $jsOpts = [
        'format' => 'YYYY-MM-DD',
        'locale' => 'hu',
        'use_button' => true,
        'js-options' => [],
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static function ($transform) {
                if (null !== $transform) {
                    /** @var DateTime $transform */
                    $transform = $transform->format('Y-m-d');
                }

                return $transform;
            },
            static function ($reverse) {
                if (null !== $reverse) {
                    $reverse = new DateTime($reverse);
                }

                return $reverse;
            }
        ));

        $builder->setAttribute('data-options', json_encode($options['js-options']));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        foreach (array_keys($this->jsOpts) as $optName) {
            $view->vars[$optName] = $options[(string) $optName];
        }

        if (!isset($view->vars['attr']['data-options'])) {
            $view->vars['attr']['data-options'] = json_encode($options['js-options']);
        }
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults($this->jsOpts);
    }

    public function getParent(): ?string
    {
        return TextType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'hgabka_datepicker';
    }
}
