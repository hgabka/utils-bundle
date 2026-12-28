<?php

namespace Hgabka\UtilsBundle\Form\Extension;

use Hgabka\UtilsBundle\Helper\DateFormats;
use Sonata\Form\Type\DatePickerType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The date pickers of Sonata (forms and filters) get the common form of the dates, unless a format is given.
 */
class LocalizedDatePickerExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [DatePickerType::class];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('format', static fn (): string => DateFormats::pattern());
    }
}
