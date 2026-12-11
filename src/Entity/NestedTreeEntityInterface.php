<?php

namespace Hgabka\UtilsBundle\Entity;

use Doctrine\Common\Collections\Collection;

interface NestedTreeEntityInterface
{
    public function getId(): ?int;

    public function getParent(): ?self;

    public function getLeft(): ?int;

    public function getRight(): ?int;

    /**
     * @return null|array<mixed>|Collection<int, mixed>
     */
    public function getChildren(): Collection|array|null;

    public function canHaveChildren(): bool;

    public function isDeleteable(): bool;

    public function getOptionLabel(string $textIndent = '-'): string;
}
