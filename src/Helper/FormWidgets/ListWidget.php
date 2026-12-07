<?php

namespace Hgabka\UtilsBundle\Helper\FormWidgets;

use Doctrine\ORM\EntityManager;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

/**
 * ListWidget.
 */
class ListWidget extends FormWidget
{
    /**
     * @var FormWidget[]
     */
    protected $widgets;

    /**
     * @param FormWidget[] $widgets
     */
    public function __construct(array $widgets = [])
    {
        parent::__construct([], []);
        $this->widgets = $widgets;
    }

    /**
     * @return FormWidget[]
     */
    public function getWidgets(): array
    {
        return $this->widgets;
    }

    /**
     * @param FormBuilderInterface $builder The form builder
     */
    public function buildForm(FormBuilderInterface $builder): void
    {
        foreach ($this->widgets as $widget) {
            $widget->buildForm($builder);
        }
    }

    public function bindRequest(Request $request): void
    {
        foreach ($this->widgets as $widget) {
            $widget->bindRequest($request);
        }
    }

    /**
     * @param EntityManager $em The entity manager
     */
    public function persist(EntityManager $em): void
    {
        foreach ($this->widgets as $widget) {
            $widget->persist($em);
        }
    }

    /**
     * @return array
     */
    public function getFormErrors(FormView $formView): array
    {
        $errors = parent::getFormErrors($formView);

        foreach ($this->widgets as $widget) {
            $errors = array_merge($errors, $widget->getFormErrors($formView));
        }

        return $errors;
    }

    /**
     * @return string
     */
    public function getTemplate(): string
    {
        return '@HgabkaUtils/FormWidgets/ListWidget/widget.html.twig';
    }

    /**
     * @return array
     */
    public function getExtraParams(Request $request): array
    {
        $params = [];
        foreach ($this->widgets as $widget) {
            $params = array_merge($params, $widget->getExtraParams($request));
        }

        return $params;
    }
}
