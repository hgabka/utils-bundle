<?php

namespace Hgabka\UtilsBundle\Form\Type;

use DateTimeInterface;
use Hgabka\UtilsBundle\Helper\DateFormats;
use Locale;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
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
        'format' => null,
        'locale' => 'hu',
        'use_button' => true,
        'js-options' => [],
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer(new CallbackTransformer(
            static fn (mixed $transform): mixed => $transform instanceof DateTimeInterface ? DateFormats::format($transform) : $transform,
            static function ($reverse) {
                if (null === $reverse || '' === $reverse) {
                    return null;
                }

                // the text can be typed in by hand: an invalid value is a form error, not a server error
                $reverse = DateFormats::parseMutable($reverse) ?? throw new TransformationFailedException('Invalid date');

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
        $view->vars['format'] ??= DateFormats::momentFormat();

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
        // the language of the picker is the one of the request
        $resolver->setDefault('locale', static fn (): string => substr(Locale::getDefault(), 0, 2));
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
