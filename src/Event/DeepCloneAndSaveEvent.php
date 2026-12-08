<?php

namespace Hgabka\UtilsBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

class DeepCloneAndSaveEvent extends Event
{
    /**
     * @param object $entity       The origin entity
     * @param object $clonedEntity The cloned entity
     */
    public function __construct(private object $entity, private object $clonedEntity)
    {
    }

    public function setClonedEntity(object $clonedEntity): static
    {
        $this->clonedEntity = $clonedEntity;

        return $this;
    }

    public function getClonedEntity(): object
    {
        return $this->clonedEntity;
    }

    public function setEntity(object $entity): static
    {
        $this->entity = $entity;

        return $this;
    }

    public function getEntity(): object
    {
        return $this->entity;
    }
}
