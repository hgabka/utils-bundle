<?php

namespace Hgabka\UtilsBundle\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The concrete entities have the level, the parent setter and the title (the nested tree fields trait or their own mapping).
 *
 * @method null|int getLevel()
 * @method string   getTitle(string $locale)
 * @method static   setParent(?self $parent)
 */
abstract class AbstractNestedTreeEntity implements NestedTreeEntityInterface, EntityInterface
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    public ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function canHaveChildren(): bool
    {
        return true;
    }

    public function isDeleteable(): bool
    {
        return !$this->isRoot();
    }

    public function isRoot(): bool
    {
        return null === $this->getParent();
    }

    /**
     * @return AbstractNestedTreeEntity[]
     */
    public function getParents(): array
    {
        $parent = $this->getParent();
        $parents = [];
        while (null !== $parent) {
            $parents[] = $parent;
            $parent = $parent->getParent();
        }

        return array_reverse($parents);
    }

    abstract public function getParent(): ?self;

    abstract public function getLeft(): ?int;

    abstract public function getRight(): ?int;

    /**
     * @return null|array<mixed>|Collection<int, mixed>
     */
    abstract public function getChildren(): Collection|array|null;

    public function getOptionLabel(string $textIndent = '-'): string
    {
        $indent = str_repeat($textIndent, $this->getLevel());

        return $indent . ' ' . $this->getTitle('hu');
    }
}
