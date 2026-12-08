<?php

namespace Hgabka\UtilsBundle\Helper;

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\UtilsBundle\Event\DeepCloneAndSaveEvent;
use Hgabka\UtilsBundle\Event\Events;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

readonly class CloneHelper
{
    public function __construct(private EntityManager $em, private EventDispatcherInterface $eventDispatcher)
    {
    }

    /**
     * @throws ORMException
     */
    public function deepCloneAndSave(object $entity): object
    {
        $clonedEntity = clone $entity;
        $this->eventDispatcher->dispatch(new DeepCloneAndSaveEvent($entity, $clonedEntity), Events::DEEP_CLONE_AND_SAVE);

        $this->em->persist($clonedEntity);
        $this->em->flush();

        $this->eventDispatcher->dispatch(new DeepCloneAndSaveEvent($entity, $clonedEntity), Events::POST_DEEP_CLONE_AND_SAVE);

        return $clonedEntity;
    }
}
