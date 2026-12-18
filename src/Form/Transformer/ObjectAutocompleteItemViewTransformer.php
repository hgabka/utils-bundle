<?php

namespace Hgabka\UtilsBundle\Form\Transformer;

use Doctrine\ORM\EntityRepository;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;

use function is_array;
use function is_string;

/**
 * @implements DataTransformerInterface<mixed, mixed>
 */
readonly class ObjectAutocompleteItemViewTransformer implements DataTransformerInterface
{
    /**
     * @param EntityRepository<object> $repository
     */
    public function __construct(protected EntityRepository $repository, protected ?string $callback)
    {
    }

    /**
     * Transforms a string into an array.
     *
     * @param mixed $value
     *
     * @throws TransformationFailedException
     *
     * @return mixed An array of entities
     */
    public function transform(mixed $value): mixed
    {
        if (!empty($value)) {
            if (is_string($value)) {
                $obj = $this->repository->find($value);
                if (!$obj) {
                    return null;
                }
                $label = null === $this->callback ? (method_exists($obj, '__toString') ? (string) $obj : '') : $obj->{$this->callback}();

                return ['id' => $value, 'label' => $label];
            }
        }

        return $value;
    }

    /**
     * Transforms choice keys into entities.
     *
     * @param mixed $value
     */
    public function reverseTransform(mixed $value): mixed
    {
        if (is_array($value)) {
            return $value['id'];
        }

        return $value;
    }
}
