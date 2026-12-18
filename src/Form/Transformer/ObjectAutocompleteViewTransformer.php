<?php

namespace Hgabka\UtilsBundle\Form\Transformer;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityRepository;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

/**
 * @implements DataTransformerInterface<mixed, mixed>
 */
readonly class ObjectAutocompleteViewTransformer implements DataTransformerInterface
{
    /**
     * @param EntityRepository<object> $repository
     */
    public function __construct(protected EntityRepository $repository, protected ?string $callback)
    {
    }

    /**
     * Transforms a collection into an array.
     *
     * @param null|Collection<int, object> $collection A collection of entities
     *
     * @throws TransformationFailedException
     *
     * @return array{items: list<array<string, mixed>>, labels: array<mixed>} the ids and the labels of the entities
     */
    public function transform(mixed $collection): array
    {
        $result = [
            'items' => [],
            'labels' => [],
        ];

        foreach ($collection ?? [] as $entity) {
            $result['items'][] = [
                'label' => null === $this->callback
                    ? (method_exists($entity, '__toString') ? (string) $entity : '') : $entity->{$this->callback}(),
                'id' => method_exists($entity, 'getId') ? $entity->getId() : null,
            ];
        }

        return $result;
    }

    /**
     * Transforms choice keys into entities.
     *
     * @param mixed $value
     *
     * @return ArrayCollection<int, mixed> a collection of entities
     */
    public function reverseTransform(mixed $value): ArrayCollection
    {
        $collection = new ArrayCollection();

        if (empty($value) || empty($value['items'])) {
            return $collection;
        }

        foreach ($value['items'] as $data) {
            $collection->add($this->repository->find($data));
        }

        return $collection;
    }
}
