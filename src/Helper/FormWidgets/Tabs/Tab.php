<?php

namespace Hgabka\UtilsBundle\Helper\FormWidgets\Tabs;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\ORMInvalidArgumentException;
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
    protected ?string $title = null;

    protected ?string $identifier = null;

    protected ?string $template = null;

    private ?FormHelper $formHelper = null;

    public function __construct(string $title, protected FormWidget $widget)
    {
        $this->title = $title;

        $this->template = '@HgabkaUtils/Tabs/tab.html.twig';
    }

    public function getWidget(): FormWidget
    {
        return $this->widget;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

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

    /**
     * @throws ORMException
     * @throws ORMInvalidArgumentException
     */
    public function persist(EntityManager $em): void
    {
        $this->widget->persist($em);
    }

    /**
     * @return array<mixed>
     */
    public function getFormErrors(FormView $formView): array
    {
        return $this->widget->getFormErrors($formView);
    }

    public function setTemplate(?string $template): void
    {
        $this->template = $template;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function setIdentifier(string $identifier): static
    {
        $this->identifier = $identifier;

        return $this;
    }

    public function getIdentifier(): ?string
    {
        return $this->identifier;
    }

    /**
     * @return array<mixed>
     */
    public function getExtraParams(Request $request): array
    {
        return $this->widget->getExtraParams($request);
    }

    protected function getFormHelper(): ?FormHelper
    {
        if (null === $this->formHelper) {
            $this->formHelper = new FormHelper();
        }

        return $this->formHelper;
    }
}
