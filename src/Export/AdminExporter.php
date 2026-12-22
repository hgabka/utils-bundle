<?php

namespace Hgabka\UtilsBundle\Export;

use Generator;
use LogicException;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQuery;

abstract class AdminExporter extends EntityExporter
{
    /** @var null|AdminInterface<object> */
    protected ?AdminInterface $admin;

    /**
     * @param AdminInterface<object> $admin
     */
    public function setAdmin(AdminInterface $admin): self
    {
        $this->admin = $admin;

        return $this;
    }

    public function getClass(): string
    {
        return $this->admin->getClass();
    }

    /**
     * @throws LogicException
     */
    public function getData(): Generator
    {
        $query = $this->createQuery();

        $doctrineQuery = $query->getDoctrineQuery();

        foreach ($doctrineQuery
                     ->toIterable() as $row) {
            yield $row;
        }
    }

    /**
     * @throws LogicException
     *
     * @return ProxyQuery<object>
     */
    protected function createQuery(): ProxyQuery
    {
        $datagrid = $this->admin->getDatagrid();
        $datagrid->buildPager();

        $query = $datagrid->getQuery();
        if (!$query instanceof ProxyQuery) {
            throw new LogicException('The exporter needs the doctrine ORM proxy query of the admin');
        }
        $alias = current($query->getQueryBuilder()->getRootAliases());

        $query->getQueryBuilder()->distinct();
        $query->getQueryBuilder()->select($alias);
        $query->setFirstResult(null);
        $query->setMaxResults(null);

        return $query;
    }
}
