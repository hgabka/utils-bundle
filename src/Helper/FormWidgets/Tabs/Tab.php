<?php

namespace Hgabka\UtilsBundle\Helper\FormWidgets\Tabs;

use Doctrine\ORM\EntityManager;
use Hgabka\UtilsBundle\Helper\FormHelper;
use Hgabka\UtilsBundle\Helper\FormWidgets\FormWidget;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

/**
 * The default tab implementation.
 */
class Tab implements TabInterface
{
    /**
     * @var string
     */
    protected $title;

    /**
     * @var FormWidget
     */
    protected $widget;

    /**
     * @var string
     */
    protected $identifier;

    /**
     * @var string
     */
    protected $template;

    /**
     * @var FormHelper
     */
    private $formHelper;

    /**
     * @param string     $title  The title
     * @param FormWidget $widget The widget
     */
    public function __construct($title, FormWidget $widget)
    {
        $this->title = $title;
        $this->widget = $widget;

        $this->template = '@HgabkaUtils/Tabs/tab.html.twig';
    }

    /**
     * @return FormWidget
     */
    public function getWidget(): FormWidget
    {
        return $this->widget;
    }

    /**
     * @return string|null
     */
    public function getTitle(): ?string
    {
        return $this->title;
    }

    /**
     * @param string $title
     *
     * @return TabInterface
     */
    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    /**
     * @param FormBuilderInterface $builder The form builder
     */
    public function buildForm(FormBuilderInterface $builder): void
    {
        $this->widget->buildForm($builder);
    }

    public function bindRequest(Request $request): void
    {
        $this->widget->bindRequest($request);
    }

    public function persist(EntityManager $em): void
    {
        $this->widget->persist($em);
    }

    /**
     * @return array
     */
    public function getFormErrors(FormView $formView): array
    {
        return $this->widget->getFormErrors($formView);
    }

    /**
     * @param string $template
     */
    public function setTemplate(?string $template): void
    {
        $this->template = $template;
    }

    /**
     * @return string|null
     */
    public function getTemplate(): ?string
    {
        return $this->template;
    }

    /**
     * @param string $identifier
     *
     * @return TabInterface
     */
    public function setIdentifier($identifier): static
    {
        $this->identifier = $identifier;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getIdentifier(): ?string
    {
        return $this->identifier;
    }

    /**
     * @return array
     */
    public function getExtraParams(Request $request): array
    {
        return $this->widget->getExtraParams($request);
    }

    /**
     * @return FormHelper|null
     */
    protected function getFormHelper(): ?FormHelper
    {
        if (null === $this->formHelper) {
            $this->formHelper = new FormHelper();
        }

        return $this->formHelper;
    }
}
