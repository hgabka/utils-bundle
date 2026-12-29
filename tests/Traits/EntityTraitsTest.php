<?php

namespace Hgabka\UtilsBundle\Tests\Traits;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Hgabka\UtilsBundle\Traits\NestedTreeFieldsTrait;
use Hgabka\UtilsBundle\Traits\TimestampableEntity;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @coversNothing
 */
class EntityTraitsTest extends TestCase
{
    /**
     * @throws ExpectationFailedException
     */
    public function testTimestampableAccessors(): void
    {
        $entity = new class {
            use TimestampableEntity;
        };
        $created = new DateTimeImmutable('2024-01-01');
        $updated = new DateTimeImmutable('2024-02-02');

        $this->assertSame($entity, $entity->setCreatedAt($created)->setUpdatedAt($updated));
        $this->assertSame([$created, $updated], [$entity->getCreatedAt(), $entity->getUpdatedAt()]);
        $this->assertNull($entity->setCreatedAt(null)->getCreatedAt());
    }

    /**
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public function testNestedTreeFields(): void
    {
        $node = new class {
            use NestedTreeFieldsTrait;
        };
        $child = new $node();
        $children = new ArrayCollection([$child]);

        $this->assertSame([null, null, null, null, null], [$node->getLeft(), $node->getLevel(), $node->getRight(), $node->getRoot(), $node->getParent()]);
        $this->assertCount(0, $node->getChildren());

        $node->setLeft(1)->setLevel(0)->setRight(4)->setRoot($node)->setChildren($children);
        $child->setParent($node);

        $this->assertSame([1, 0, 4, $node, $children, $node], [$node->getLeft(), $node->getLevel(), $node->getRight(), $node->getRoot(), $node->getChildren(), $child->getParent()]);
    }

    /**
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws RuntimeException
     */
    public function testTranslateCreatesTranslationsPerLocale(): void
    {
        $entity = $this->translatable();

        $hu = $entity->translate('hu');
        $en = $entity->translate('en');

        $this->assertInstanceOf(TraitTranslation::class, $hu);
        $this->assertSame('hu', $hu->getLocale());
        $this->assertNotSame($hu, $en);
        $this->assertSame($hu, $entity->translate('hu'));
        $this->assertCount(2, $entity->getTranslations());
        $this->assertSame($entity, $hu->getTranslatable());
    }

    /**
     * @throws ExpectationFailedException
     * @throws RuntimeException
     */
    public function testTranslateUsesTheCurrentLocaleByDefault(): void
    {
        $entity = $this->translatable();
        $entity->setCurrentLocale('de');

        $this->assertSame('de', $entity->translate()->getLocale());
        $this->assertSame('de', $entity->getCurrentLocale());
    }

    /**
     * @throws RuntimeException
     */
    public function testTranslateWithoutAnyLocaleFails(): void
    {
        $this->expectException(RuntimeException::class);
        $this->translatable()->translate();
    }

    private function translatable(): TraitTranslatable
    {
        return new TraitTranslatable();
    }
}
