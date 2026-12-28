<?php

namespace Hgabka\UtilsBundle\Form\Type;

use DateTimeInterface;
use Hgabka\UtilsBundle\Helper\DateFormats;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

class DateTimepickerType extends DatepickerType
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
            static fn (mixed $transform): mixed => $transform instanceof DateTimeInterface ? DateFormats::format($transform, true, true) : $transform,
            static function ($reverse) {
                if (null === $reverse || '' === $reverse) {
                    return null;
                }

                $reverse = DateFormats::parseMutable($reverse) ?? throw new TransformationFailedException('Invalid date');

                return $reverse;
            }
        ));
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        parent::finishView($view, $form, $options);
        if (null === $options['format']) {
            $view->vars['format'] = DateFormats::momentFormat(true, true);
        }
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'datetimepicker';
    }
}
