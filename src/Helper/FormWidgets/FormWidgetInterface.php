<?php

namespace Hgabka\UtilsBundle\Helper\FormWidgets;

use Doctrine\ORM\EntityManager;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

/**
 * A tab can be added to the TabPane and show fields or other information of a certain entity.
 */
interface FormWidgetInterface
{
    /**
     * @param FormBuilderInterface $builder The form builder
     */
    public function buildForm(FormBuilderInterface $builder): void;

    public function bindRequest(Request $request): void;

    /**
     * @param EntityManager $em The entity manager
     */
    public function persist(EntityManager $em): void;

    /**
     * @return array<mixed>
     */
    public function getFormErrors(FormView $formView): array;

    public function getIdentifier(): ?string;

    public function setIdentifier(string $identifier): static;

    public function getTemplate(): ?string;

    /**
     * @return array<mixed>
     */
    public function getExtraParams(Request $request): array;
}
