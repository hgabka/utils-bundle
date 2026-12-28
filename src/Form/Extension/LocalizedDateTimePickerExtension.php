<?php

namespace Hgabka\UtilsBundle\Form\Extension;

use Hgabka\UtilsBundle\Helper\DateFormats;
use Sonata\Form\Type\DateTimePickerType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The date and time pickers of Sonata get the common form of the dates, with the seconds they offer.
 */
class LocalizedDateTimePickerExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [DateTimePickerType::class];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('format', static fn (Options $options): string => DateFormats::pattern(true, false !== ($options['datepicker_options']['display']['components']['seconds'] ?? null)));
    }
}
