<?php

namespace Hgabka\UtilsBundle\Event;

use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\Event;

class AdminListEvent extends Event
{
    /**
     * @var object
     */
    protected $entity;

    /**
     * @var Response
     */
    protected $response;

    /**
     * AdminListEvent constructor.
     *
     * @param object $entity
     */
    public function __construct(
        $entity,
        protected Request $request,
        protected ?FormInterface $form = null,
    ) {
        $this->entity = $entity;
    }

    /**
     * @return object
     */
    public function getEntity()
    {
        return $this->entity;
    }

    public function getRequest(): Request
    {
        return $this->request;
    }

    /**
     * @return null|FormInterface
     */
    public function getForm()
    {
        return $this->form;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }

    /**
     * Sets a response and stops event propagation.
     */
    public function setResponse(Response $response): void
    {
        $this->response = $response;

        $this->stopPropagation();
    }
}
