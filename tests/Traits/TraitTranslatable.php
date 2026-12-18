<?php

namespace Hgabka\UtilsBundle\Tests\Traits;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\UtilsBundle\Traits\TranslatableTrait;

/**
 * @implements TranslatableInterface<TraitTranslation>
 */
class TraitTranslatable implements TranslatableInterface
{
    /**
     * @use TranslatableTrait<TraitTranslation>
     */
    use TranslatableTrait;

    /**
     * @var Collection<int|string, TraitTranslation>
     */
    #[Hgabka\Translations(targetEntity: TraitTranslation::class)]
    private Collection $translations;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
    }

    public static function getTranslationEntityClass(): string
    {
        return TraitTranslation::class;
    }
}
