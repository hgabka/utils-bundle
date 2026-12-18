<?php

namespace Hgabka\UtilsBundle\Tests\Traits;

use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\Entity\TranslationTrait;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\Doctrine\Translatable\TranslationInterface;

/**
 * @implements TranslationInterface<TraitTranslatable>
 */
class TraitTranslation implements TranslationInterface
{
    /**
     * @use TranslationTrait<TraitTranslatable>
     */
    use TranslationTrait;

    /** @var null|TraitTranslatable */
    #[Hgabka\Translatable(targetEntity: TraitTranslatable::class)]
    protected ?TranslatableInterface $translatable = null;
}
