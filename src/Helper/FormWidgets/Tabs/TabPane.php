<?php

namespace Hgabka\UtilsBundle\Helper\FormWidgets\Tabs;

use Doctrine\ORM\EntityManager;
use Hgabka\UtilsBundle\Helper\Slugifier;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

/**
 * A tab pane is a container which holds tabs.
 */
class TabPane
{
    /**
     * @var string
     */
    protected $identifier;

    /**
     * @var TabInterface[]
     */
    protected $tabs = [];

    /**
     * @var string
     */
    protected $activeTab;

    /**
     * @var FormFactoryInterface
     */
    protected $formFactory;

    /**
     * @var Form
     */
    protected $form;

    /**
     * @var FormView
     */
    protected $formView;

    protected ?Slugifier $slugifier = null;

    /**
     * @param string               $identifier  The identifier
     * @param Request              $request     The request
     * @param FormFactoryInterface $formFactory The form factory
     */
    public function __construct($identifier, Request $request, FormFactoryInterface $formFactory)
    {
        $this->identifier = $identifier;
        $this->formFactory = $formFactory;

        $this->slugifier = new Slugifier();
        if ($request->request->get('currenttab')) {
            $this->activeTab = $request->request->get('currenttab');
        } elseif (\Hgabka\UtilsBundle\Helper\RequestHelper::get($request, 'currenttab')) {
            $this->activeTab = \Hgabka\UtilsBundle\Helper\RequestHelper::get($request, 'currenttab');
        }
    }

    /**
     * @return FormInterface
     */
    public function buildForm()
    {
        $builder = $this->formFactory->createBuilder(FormType::class, null);

        foreach ($this->tabs as $tab) {
            $tab->buildForm($builder);
        }

        $this->form = $builder->getForm();

        return $this->form;
    }

    public function bindRequest(Request $request): void
    {
        $this->form->handleRequest($request);

        foreach ($this->tabs as $tab) {
            $tab->bindRequest($request);
        }
    }

    /**
     * @param EntityManager $em The entity manager
     */
    public function persist(EntityManager $em): void
    {
        foreach ($this->tabs as $tab) {
            $tab->persist($em);
        }
    }

    /**
     * @param TabInterface $tab      The tab
     * @param null|int     $position The position
     *
     * @return TabPane
     */
    public function addTab(TabInterface $tab, ?int $position = null): static
    {
        $identifier = $tab->getIdentifier();
        if (!$identifier || empty($identifier)) {
            $tab->setIdentifier($this->generateIdentifier($tab));
        }

        if (null !== $position && is_numeric($position) && $position < \count($this->tabs)) {
            array_splice($this->tabs, $position, 0, [$tab]);
        } else {
            $this->tabs[] = $tab;
        }

        return $this;
    }

    /**
     * @return TabPane
     */
    public function removeTab(TabInterface $tab): static
    {
        if (\in_array($tab, $this->tabs, true)) {
            unset($this->tabs[array_search($tab, $this->tabs, true)]);
            $this->reindexTabs();
        }

        return $this;
    }

    /**
     * @param string $title
     *
     * @return TabPane
     */
    public function removeTabByTitle(string $title): static
    {
        foreach ($this->tabs as $key => $tab) {
            if ($tab->getTitle() === $title) {
                unset($this->tabs[$key]);
                $this->reindexTabs();

                return $this;
            }
        }

        return $this;
    }

    /**
     * @param int $position
     *
     * @return TabPane
     */
    public function removeTabByPosition(int $position): static
    {
        if (is_numeric($position) && $position < \count($this->tabs)) {
            array_splice($this->tabs, $position, 1);
        }

        return $this;
    }

    /**
     * @return TabInterface[]
     */
    public function getTabs(): array
    {
        return $this->tabs;
    }

    /**
     * @param string $title
     *
     * @return null|TabInterface
     */
    public function getTabByTitle(string $title): ?TabInterface
    {
        foreach ($this->tabs as $key => $tab) {
            if ($tab->getTitle() === $title) {
                return $this->tabs[$key];
            }
        }

        return null;
    }

    /**
     * @param int $position
     *
     * @return null|TabInterface
     */
    public function getTabByPosition(int $position): ?TabInterface
    {
        if (is_numeric($position) && $position < \count($this->tabs)) {
            return $this->tabs[$position];
        }

        return null;
    }

    /**
     * @return string
     */
    public function getActiveTab(): string
    {
        return !empty($this->activeTab) ? $this->activeTab : $this->tabs[0]->getIdentifier();
    }

    /**
     * @return Form
     */
    public function getForm()
    {
        return $this->form;
    }

    /**
     * @return FormView
     */
    public function getFormView()
    {
        if (null === $this->formView) {
            $this->formView = $this->form->createView();
        }

        return $this->formView;
    }

    /**
     * @return bool
     */
    public function isValid(): bool
    {
        return $this->form->isValid();
    }

    /**
     * @return array
     */
    public function getExtraParams(Request $request): array
    {
        $extraParams = [];
        foreach ($this->getTabs() as $tab) {
            $extraParams = array_merge($extraParams, $tab->getExtraParams($request));
        }

        return $extraParams;
    }

    /**
     * @return string
     */
    private function generateIdentifier(TabInterface $tab)
    {
        return $this->slugifier->slugify($tab->getTitle());
    }

    /**
     * Reset the indexes of the tabs.
     */
    private function reindexTabs(): void
    {
        $this->tabs = array_values($this->tabs);
    }
}
