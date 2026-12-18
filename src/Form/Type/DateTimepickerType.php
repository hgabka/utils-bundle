<?php

namespace Hgabka\UtilsBundle\Form\Type;

use DateTime;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class DateTimepickerType extends DatepickerType
{
    /** @var mixed */
    protected mixed $jsOpts = [
        'format' => 'YYYY-MM-DD HH:mm:ss',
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
                    $transform = $transform->format('Y-m-d H:i:s');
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
