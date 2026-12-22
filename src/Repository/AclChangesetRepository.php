<?php

namespace Hgabka\UtilsBundle\Repository;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Hgabka\UtilsBundle\Entity\AclChangeset;
use SortDirection;

/**
 * ACL changeset repository.
 *
 * @extends EntityRepository<AclChangeset>
 */
class AclChangesetRepository extends EntityRepository
{
    /**
     * Find a changeset with status RUNNING.
     *
     * @throws NonUniqueResultException
     *
     * @return null|AclChangeset
     */
    public function findRunningChangeset(): mixed
    {
        $qb = $this->createQueryBuilder('ac')
            ->select('ac')
            ->where('ac.status = :status')
            ->addOrderBy('ac.id', SortDirection::Ascending)
            ->setMaxResults(1)
            ->setParameter('status', AclChangeset::STATUS_RUNNING);

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Fetch the oldest acl changeset for state NEW.
     *
     * @throws NonUniqueResultException
     *
     * @return null|AclChangeset
     */
    public function findNewChangeset(): mixed
    {
        $qb = $this->createQueryBuilder('ac')
            ->select('ac')
            ->where('ac.status = :status')
            ->addOrderBy('ac.id', SortDirection::Ascending)
            ->setMaxResults(1)
            ->setParameter('status', AclChangeset::STATUS_NEW);

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Check if there are pending changesets.
     *
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function hasPendingChangesets(): bool
    {
        $qb = $this->createQueryBuilder('ac')
            ->select('count(ac)')
            ->where('ac.status = :status')
            ->setParameter('status', AclChangeset::STATUS_NEW);

        return 0 !== $qb->getQuery()->getSingleScalarResult();
    }
}
