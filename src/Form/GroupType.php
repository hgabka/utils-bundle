<?php

namespace Hgabka\UtilsBundle\Form;

use Doctrine\ORM\EntityRepository;
use Hgabka\UtilsBundle\Entity\Role;
use SortDirection;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * GroupType defines the form used for {@link Group}.
 */
class GroupType extends AbstractType
{
    /**
     * {@inheritdoc}
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(
                'name',
                TextType::class,
                [
                    'required' => true,
                    'label' => 'settings.group.name',
                ]
            )
            ->add(
                'rolesCollection',
                EntityType::class,
                [
                    'label' => 'settings.group.roles',
                    'class' => Role::class,
                    'query_builder' => static function (EntityRepository $er) {
                        return $er->createQueryBuilder('r')
                            ->orderBy('r.name', SortDirection::Ascending);
                    },
                    'multiple' => true,
                    'expanded' => false,
                    'required' => true,
                    'choice_label' => 'name',
                    'choice_translation_domain' => null,
                    'attr' => [
                        'placeholder' => 'settings.group.roles_placeholder',
                        'class' => 'js-advanced-select form-control advanced-select',
                    ],
                ]
            );
    }

    /**
     * {@inheritdoc}
     */
    public function getBlockPrefix(): string
    {
        return 'group';
    }
}
