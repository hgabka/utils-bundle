<?php

namespace Hgabka\UtilsBundle\Controller;

use Doctrine\Persistence\ManagerRegistry;
use Hgabka\UtilsBundle\Admin\AbstractSortableAdmin;
use InvalidArgumentException;
use LogicException;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PropertyAccess\Exception\AccessException;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Symfony\Component\PropertyAccess\PropertyAccess;

/**
 * @extends CRUDController<object>
 */
class SortableCRUDController extends CRUDController
{
    /**
     * @throws AccessException
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws NotFoundHttpException
     * @throws UnexpectedTypeException
     * @throws \Symfony\Component\PropertyAccess\Exception\InvalidArgumentException
     */
    public function sortingAction(Request $request, ManagerRegistry $doctrine): Response
    {
        if (!$request->isXmlHttpRequest()) {
            throw $this->createNotFoundException();
        }

        $admin = $this->admin;
        if (!$admin instanceof AbstractSortableAdmin) {
            throw new LogicException('The sortable controller belongs to a sortable admin');
        }

        if (!$admin->hasAccess('list')) {
            return new Response();
        }

        if (!$request->request->has('positions')) {
            return new Response();
        }
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        foreach ($request->request->all('positions') as $id => $position) {
            $object = $admin->getObject($id);
            if ($object) {
                $propertyAccessor->setValue($object, $admin->getSortField(), $position);
            }
        }

        $doctrine->getManager()->flush();

        return new Response();
    }
}
