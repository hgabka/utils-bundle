<?php

namespace Hgabka\UtilsBundle\Helper\FormWidgets;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\ORMInvalidArgumentException;
use Hgabka\UtilsBundle\Helper\FormHelper;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

/**
 * The default tab implementation.
 */
class FormWidget implements FormWidgetInterface
{
    /**
     * @var null|string
     */
    protected mixed $identifier = null;

    /** @var array<mixed> */
    protected ?array $types = [];

    /** @var array<mixed> */
    protected ?array $data = [];

    /** @var array<mixed> */
    protected ?array $options = [];

    protected ?string $template = null;

    private ?FormHelper $formHelper = null;

    /**
     * @param array<mixed>         $data    The data attached to the types
     * @param array<string, mixed> $options
     * @param array<mixed>         $types
     */
    public function __construct(array $types = [], array $data = [], array $options = [])
    {
        $this->types = $types;
        $this->data = $data;
        $this->options = $options;

        $this->setTemplate('@HgabkaUtils/FormWidgets/FormWidget/widget.html.twig');
    }

    /**
     * @param FormBuilderInterface $builder The form builder
     */
    public function buildForm(FormBuilderInterface $builder): void
    {
        $data = $builder->getData();

        foreach ($this->types as $name => $type) {
            $builder->add($name, $type, $this->options[$name]);
            $data[$name] = $this->data[$name];
        }

        $builder->setData($data);
    }

    public function bindRequest(Request $request): void
    {
    }

    /**
     * @throws ORMException
     * @throws ORMInvalidArgumentException
     */
    public function persist(EntityManager $em): void
    {
        foreach ($this->data as $item) {
            $em->persist($item);
        }
    }

    /**
     * @return array<mixed>
     */
    public function getFormErrors(FormView $formView): array
    {
        $formViews = [];
        foreach ($this->types as $name => $type) {
            $formViews[] = $formView[$name];
        }

        $formHelper = $this->getFormHelper();

        return $formHelper->getRecursiveErrorMessages($formViews);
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
     * @param mixed                $data    the data of the type (a form model, an entity ...)
     * @param array<string, mixed> $options
     */
    public function addType(string $name, AbstractType|string|null $type, mixed $data = null, array $options = []): self
    {
        // Get fully qualified class name of form if not provided as string
        if ($type instanceof AbstractType) {
            $type = $type::class;
        }
        $this->types[$name] = $type;
        $this->data[$name] = $data;
        $this->options[$name] = $options;

        return $this;
    }

    /**
     * @return AbstractType[]
     */
    public function getTypes(): array
    {
        return $this->types;
    }

    /**
     * @return array<mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * @return array<mixed>
     */
    public function getExtraParams(Request $request): array
    {
        return [];
    }

    /**
     * @return array<mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    protected function getFormHelper(): ?FormHelper
    {
        if (null === $this->formHelper) {
            $this->formHelper = new FormHelper();
        }

        return $this->formHelper;
    }
}
