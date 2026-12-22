<?php

namespace Hgabka\UtilsBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * HTML5 range type field.
 */
class RangeType extends AbstractType
{
    /**
     * {@inheritdoc}
     *
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['attr' => ['min' => 0, 'max' => 100, 'step' => 1]]);
    }

    /**
     * Get parent.
     */
    public function getParent(): ?string
    {
        return IntegerType::class;
    }

    /**
     * Get name.
     */
    public function getBlockPrefix(): string
    {
        return 'range';
    }
}
