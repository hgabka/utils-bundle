<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\Mapping\RuntimeReflectionService;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;

class ToArrayAuthor
{
    public ?int $id = 1;

    public ?string $name = 'Ada';

    /** @var list<ToArrayPost> */
    public array $posts = [];

    public ?ToArrayPost $favourite = null;
}

class ToArrayPost
{
    public ?int $id = 10;

    public ?string $title = 'First';

    public ?ToArrayAuthor $author = null;
}

/**
 * @coversNothing
 */
class EntityToArrayTest extends TestCase
{
    public function testFieldsOnly(): void
    {
        $this->assertSame(['id' => 1, 'name' => 'Ada'], $this->utils()->entityToArray(new ToArrayAuthor(), 0));
    }

    public function testNullAndEmptyGiveAnEmptyArray(): void
    {
        $this->assertSame([], $this->utils()->entityToArray(null));
    }

    public function testAssociationsAreFollowedUpToTheMaxLevel(): void
    {
        $author = new ToArrayAuthor();
        $post = new ToArrayPost();
        $post->author = $author;
        $author->favourite = $post;

        $result = $this->utils()->entityToArray($author, 1);

        $this->assertSame(1, $result['id']);
        $this->assertSame(['id' => 10, 'title' => 'First'], $result['favourite']);
    }

    public function testANullAssociationIsAnEmptyArray(): void
    {
        $this->assertSame([], $this->utils()->entityToArray(new ToArrayAuthor(), 1)['favourite']);
    }

    private function metadata(string $class, array $fields, array $associations): ClassMetadata
    {
        $metadata = new ClassMetadata($class);
        foreach ($fields as $field) {
            $metadata->mapField(['fieldName' => $field, 'type' => 'string']);
        }
        foreach ($associations as $field => $target) {
            $metadata->mapManyToOne(['fieldName' => $field, 'targetEntity' => $target]);
        }

        $metadata->wakeupReflection(new RuntimeReflectionService());

        return $metadata;
    }

    private function utils(): HgabkaUtils
    {
        $map = [
            ToArrayAuthor::class => $this->metadata(ToArrayAuthor::class, ['id', 'name'], ['favourite' => ToArrayPost::class]),
            ToArrayPost::class => $this->metadata(ToArrayPost::class, ['id', 'title'], ['author' => ToArrayAuthor::class]),
        ];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturnCallback(static fn (string $class) => $map[$class]);
        $doctrine = new class($em) {
            public function __construct(private EntityManagerInterface $em)
            {
            }

            public function getManager(): EntityManagerInterface
            {
                return $this->em;
            }
        };
        $container = new Container();
        $container->set('doctrine', $doctrine);

        return new HgabkaUtils($container);
    }
}
