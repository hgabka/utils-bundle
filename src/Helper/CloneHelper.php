<?php

namespace Hgabka\UtilsBundle\Helper;

use Doctrine\ORM\EntityManager;
use Hgabka\UtilsBundle\Event\DeepCloneAndSaveEvent;
use Hgabka\UtilsBundle\Event\Events;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class CloneHelper
{
    /**
     * @param EntityManager            $em              The EntityManager
     * @param EventDispatcherInterface $eventDispatcher The EventDispatchInterface
     */
    public function __construct(private EntityManager $em, private EventDispatcherInterface $eventDispatcher)
    {
    }

    /**
     * @param mixed $entity
     *
     * @return mixed
     */
    public function deepCloneAndSave($entity): object
    {
        $clonedEntity = clone $entity;
        $this->eventDispatcher->dispatch(new DeepCloneAndSaveEvent($entity, $clonedEntity, $this->em), Events::DEEP_CLONE_AND_SAVE);

        $this->em->persist($clonedEntity);
        $this->em->flush();

        $this->eventDispatcher->dispatch(new DeepCloneAndSaveEvent($entity, $clonedEntity, $this->em), Events::POST_DEEP_CLONE_AND_SAVE);

        return $clonedEntity;
    }
}
