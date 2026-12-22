<?php

namespace Hgabka\UtilsBundle\EventListener;

use Hgabka\UtilsBundle\Entity\DeepCloneInterface;
use Hgabka\UtilsBundle\Event\DeepCloneAndSaveEvent;

/**
 * This listener will make sure the id isn't copied for AbstractEntities.
 */
readonly class CloneListener
{
    public function onDeepCloneAndSave(DeepCloneAndSaveEvent $event): void
    {
        $clonedEntity = $event->getClonedEntity();

        if (method_exists($clonedEntity, 'setId')) {
            $clonedEntity->setId(null);
        }

        if ($clonedEntity instanceof DeepCloneInterface) {
            $clonedEntity->deepClone();
        }
    }
}
