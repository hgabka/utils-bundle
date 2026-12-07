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
     * @var FormInterface
     */
    protected $form;

    /**
     * @var Request
     */
    protected $request;

    /**
     * @var Response
     */
    protected $response;

    /**
     * AdminListEvent constructor.
     *
     * @param object $entity
     */
    public function __construct($entity, Request $request, FormInterface $form = null)
    {
        $this->entity = $entity;
        $this->request = $request;
        $this->form = $form;
    }

    /**
     * @return object
     */
    public function getEntity()
    {
        return $this->entity;
    }

    /**
     * @return Request
     */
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

    /**
     * @return Response|null
     */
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
