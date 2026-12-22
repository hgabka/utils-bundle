<?php

namespace Hgabka\UtilsBundle\Repository;

use BadMethodCallException;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityNotFoundException;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\QueryBuilder;
use Exception;
use Gedmo\Tree\Entity\Repository\NestedTreeRepository as BaseTreeRepository;
use Hgabka\UtilsBundle\Entity\NestedTreeEntityInterface;
use InvalidArgumentException;
use Stringable;

use function array_key_exists;
use function count;

/**
 * @template T of object
 *
 * @extends BaseTreeRepository<T>
 */
class NestedTreeRepository extends BaseTreeRepository
{
    /**
     * @return mixed
     */
    public function getRoot(): mixed
    {
        $rootNodes = $this->getRootNodes();
        foreach ($rootNodes as $rootNode) {
            return $rootNode;
        }

        return null;
    }

    /**
     * @throws Exception
     * @throws ORMException
     */
    public function save(NestedTreeEntityInterface $object): void
    {
        $em = $this->getEntityManager();
        $parent = $object->getParent();

        $em->beginTransaction();

        try {
            if (null !== $parent && null === $object->getId()) {
                $this->persistInOrderedTree($object, $parent);
            } else {
                $em->persist($object);
            }
            $em->flush();
            $em->commit();
        } catch (Exception $e) {
            $em->rollback();

            throw $e;
        }
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function delete(NestedTreeEntityInterface $object): void
    {
        $em = $this->getEntityManager();

        $this->deleteChildren($object);
        $em->remove($object);
        $em->flush();
    }

    /**
     * Used as querybuilder for Category entity selectors.
     *
     * @param null|NestedTreeEntityInterface $ignoreSubtree Category (with children) that has to be filtered out (optional)
     *
     * @throws InvalidArgumentException
     */
    public function selectTreeQueryBuilder(?NestedTreeEntityInterface $ignoreSubtree = null): QueryBuilder
    {
        /** @var QueryBuilder $qb */
        $qb = $this->createQueryBuilder('f');
        $qb->orderBy('f.lft');

        // Fetch all Categorys except the current one and its children
        if (null !== $ignoreSubtree && null !== $ignoreSubtree->getId()) {
            $orX = $qb->expr()->orX();
            $orX->add('f.rgt > :right')
                ->add('f.lft < :left')
            ;

            $qb->andWhere($orX)
               ->setParameter('left', $ignoreSubtree->getLeft())
               ->setParameter('right', $ignoreSubtree->getRight())
            ;
        }

        return $qb;
    }

    /**
     * @throws \Gedmo\Exception\InvalidArgumentException
     *
     * @return array<mixed>
     */
    public function getParentIds(NestedTreeEntityInterface $object): array
    {
        /** @var QueryBuilder $qb */
        $qb = $this->getPathQueryBuilder($object)
                   ->select('node.id')
        ;

        $result = $qb->getQuery()->getScalarResult();
        $ids = array_map('current', $result);

        return $ids;
    }

    /**
     * @throws EntityNotFoundException
     * @throws \Gedmo\Exception\InvalidArgumentException
     */
    public function getRootFor(NestedTreeEntityInterface $object): ?object
    {
        $ids = $this->getParentIds($object);

        return isset($ids[0]) ? $this->getObject($ids[0]) : null;
    }

    /**
     * @throws \Gedmo\Exception\InvalidArgumentException
     *
     * @return array<mixed>
     */
    public function getHierarchy(?NestedTreeEntityInterface $root = null, bool $includeNode = false): array|string
    {
        return $this->childrenHierarchy($root, false, [], $includeNode);
    }

    public function getAllObjectsQueryBuilder(?int $limit = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('object')
                   ->select('object')
                   ->where('object.parent is null')
        ;

        if (false === (null === $limit)) {
            $qb->setMaxResults($limit);
        }

        return $qb;
    }

    /**
     * @return mixed
     */
    public function getAllObjects(?int $limit = null): mixed
    {
        return $this->getAllObjectsQueryBuilder($limit)->getQuery()->getResult();
    }

    /**
     * @throws EntityNotFoundException
     */
    public function getObject(?int $id): object
    {
        $category = $this->find($id);
        if (!$category) {
            throw new EntityNotFoundException();
        }

        return $category;
    }

    /**
     * @return array<mixed>
     */
    public function getChoices(): array
    {
        $ret = [];

        $objects = $this
            ->createQueryBuilder('c')
            ->where('c.lvl = :lvl')
            ->setParameter('lvl', 2)
            ->orderBy('c.lft')
            ->getQuery()
            ->getResult()
        ;

        foreach ($objects as $cat) {
            /** @var NestedTreeEntityInterface $cat */
            $parent = $cat->getParent();
            if (null === $parent) {
                continue;
            }

            $parentKey = $parent instanceof Stringable ? (string) $parent : (string) $parent->getId();
            if (!array_key_exists($parentKey, $ret)) {
                $ret[$parentKey] = [];
            }

            $ret[$parentKey][$cat->getId()] = $cat;
        }

        return $ret;
    }

    /**
     * @throws BadMethodCallException
     */
    private function persistInOrderedTree(NestedTreeEntityInterface $object, NestedTreeEntityInterface $parent): void
    {
        // Find where to insert the new item
        $children = $parent->getChildren(true); // @phpstan-ignore arguments.count
        if ($children instanceof Collection ? $children->isEmpty() : [] === $children) {
            // No children yet - insert as first child
            $this->persistAsFirstChildOf($object, $parent);
        } else {
            $this->persistAsLastChildOf($object, $parent);
        }
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    private function deleteChildren(NestedTreeEntityInterface $object): void
    {
        $em = $this->getEntityManager();

        /** @var NestedTreeEntityInterface $child */
        foreach ($object->getChildren() ?? [] as $child) {
            $this->deleteChildren($child);
            $em->remove($child);
        }
        $em->flush();
    }
}
