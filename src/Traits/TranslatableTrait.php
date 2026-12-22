<?php

namespace Hgabka\UtilsBundle\Traits;

use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\Entity\TranslatableTrait as BaseTranslatableTrait;
use Hgabka\Doctrine\Translatable\TranslationInterface;
use RuntimeException;

/**
 * The translations of an entity and its current locale. The using class names its translation class with
 * "@use TranslatableTrait<MyTranslation>", and has the $translations collection (see the base trait) and the static
 * getTranslationEntityClass().
 *
 * @template T of TranslationInterface
 */
trait TranslatableTrait
{
    /**
     * @use BaseTranslatableTrait<T>
     */
    use BaseTranslatableTrait;

    /**
     * @Hgabka\CurrentLocale
     */
    #[Hgabka\CurrentLocale]
    private ?string $currentLocale = null;

    /**
     * Cache current translation. Useful in Doctrine 2.4+.
     *
     * @var null|T
     */
    private ?TranslationInterface $currentTranslation = null;

    /**
     * The class of the translations of this entity.
     *
     * @return class-string<T>
     */
    abstract public static function getTranslationEntityClass(): string;

    public function getCurrentLocale(): ?string
    {
        return $this->currentLocale;
    }

    public function setCurrentLocale(?string $locale): self
    {
        $this->currentLocale = $locale;

        return $this;
    }

    /**
     * @throws RuntimeException
     *
     * @return null|T
     */
    public function translate(?string $locale = null): ?TranslationInterface
    {
        if (null === $locale) {
            $locale = $this->currentLocale;
        }

        if (!$locale) {
            throw new RuntimeException('No locale has been set and currentLocale is empty');
        }

        if ($this->currentTranslation && $this->currentTranslation->getLocale() === $locale) {
            return $this->currentTranslation;
        }

        $translation = $this->translations->get($locale);
        if (null === $translation) {
            $class = static::getTranslationEntityClass();
            $translation = new $class();
            $translation->setLocale($locale);
            $this->addTranslation($translation);
        }

        $this->currentTranslation = $translation;

        return $translation;
    }
}
