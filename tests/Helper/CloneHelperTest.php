<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use Doctrine\ORM\EntityManager;
use Hgabka\UtilsBundle\Event\DeepCloneAndSaveEvent;
use Hgabka\UtilsBundle\Event\Events;
use Hgabka\UtilsBundle\Helper\CloneHelper;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @coversNothing
 */
class CloneHelperTest extends TestCase
{
    public function testTheCloneIsPersistedBetweenTheTwoEvents(): void
    {
        $calls = [];
        $entity = new stdClass();
        $entity->name = 'origin';

        $em = $this->createMock(EntityManager::class);
        $em->expects($this->once())->method('persist')->willReturnCallback(static function (object $cloned) use (&$calls): void {
            $calls[] = 'persist';
        });
        $em->expects($this->once())->method('flush')->willReturnCallback(static function () use (&$calls): void {
            $calls[] = 'flush';
        });

        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->expects($this->exactly(2))->method('dispatch')->willReturnCallback(
            function (object $event, ?string $name) use (&$calls, $entity): object {
                $this->assertInstanceOf(DeepCloneAndSaveEvent::class, $event);
                $this->assertSame($entity, $event->getEntity());
                $this->assertNotSame($entity, $event->getClonedEntity());
                $calls[] = $name;

                return $event;
            },
        );

        $cloned = new CloneHelper($em, $dispatcher)->deepCloneAndSave($entity);

        $this->assertNotSame($entity, $cloned);
        $this->assertSame('origin', $cloned->name);
        $this->assertSame([Events::DEEP_CLONE_AND_SAVE, 'persist', 'flush', Events::POST_DEEP_CLONE_AND_SAVE], $calls);
    }
}
