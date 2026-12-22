<?php

namespace Hgabka\UtilsBundle\Controller;

use Doctrine\ORM\Exception\ORMException;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Hgabka\UtilsBundle\Admin\NestedTreeAdmin;
use Hgabka\UtilsBundle\Entity\AbstractNestedTreeEntity;
use Hgabka\UtilsBundle\Entity\NestedTreeEntityInterface;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use Hgabka\UtilsBundle\Repository\NestedTreeRepository;
use InvalidArgumentException;
use LogicException;
use Sonata\AdminBundle\Controller\CRUDController;
use Sonata\AdminBundle\Exception\LockException;
use Sonata\AdminBundle\Exception\ModelManagerException;
use Sonata\AdminBundle\Exception\ModelManagerThrowable;
use Symfony\Component\Form\Exception\RuntimeException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @extends CRUDController<NestedTreeEntityInterface>
 */
class NestedTreeCRUDController extends CRUDController
{
    public function __construct(protected ManagerRegistry $doctrine)
    {
    }

    /**
     * @throws InvalidArgumentException
     * @throws LockException
     * @throws LogicException
     * @throws ModelManagerThrowable
     * @throws RuntimeException
     * @throws \Symfony\Component\Form\Exception\LogicException
     * @throws BadRequestException
     * @throws Exception
     * @throws ORMException
     */
    public function listAction(Request $request): Response
    {
        $this->admin->checkAccess('list');

        $preResponse = $this->preList($request);
        if (null !== $preResponse) {
            return $preResponse;
        }

        $em = $this->doctrine;
        $repo = $this->getTreeRepository();

        $folderId = RequestHelper::get($request, $this->admin->getIdParameter());

        // @var Folder $folder
        $folder = empty($folderId) ? $repo->findOneBy(['parent' => null]) : $repo->find($folderId);

        $sub = $this->admin->getNewInstance();
        if (!$sub instanceof AbstractNestedTreeEntity) {
            throw new LogicException('The entity of a nested tree admin has to extend the abstract nested tree entity');
        }
        $sub->setParent($folder instanceof AbstractNestedTreeEntity ? $folder : null);
        $this->admin->setSubject($sub);
        $subForm = $this->getNestedTreeAdmin()->getSubFormBuilder()->getForm();
        $subForm->setData($sub);

        $this->admin->setSubject($folder);
        $editForm = $this->admin->getForm();
        $editForm->setData($folder);
        $editForm->handleRequest($request);

        if ($editForm->isSubmitted()) {
            $this->admin->checkAccess('edit', $folder);

            if ($editForm->isValid()) {
                $this->admin->update($folder);
                $repo->save($folder);
                $em->getManager()->flush();
                $this->addFlash(
                    'sonata_flash_success',
                    $this->trans('kuma_admin_list.messages.edit_success', [], 'messages'),
                );

                return new RedirectResponse(
                    $this->admin->generateUrl('list', [$this->admin->getIdParameter() => $folderId]),
                );
            }
            $this->addFlash(
                'sonata_flash_error',
                $this->trans('kuma_admin_list.messages.edit_error', [], 'messages'),
            );

            return new RedirectResponse(
                $this->admin->generateUrl('list', [$this->admin->getIdParameter() => $folderId]),
            );
        }

        return $this->render(
            '@HgabkaUtils/Admin/NestedTree/list.html.twig',
            [
                'repo' => $repo,
                'subform' => $subForm->createView(),
                'editform' => $editForm->createView(),
                'object' => $folder,
                'admin' => $this->admin,
                'base_template' => $this->getBaseTemplate(),
                'objectId' => $folder ? $folder->getId() : null,
            ],
        );
    }

    /**
     * @throws InvalidArgumentException
     * @throws \RuntimeException
     * @throws LogicException
     */
    public function reorderAction(Request $request): Response
    {
        $this->admin->checkAccess('reorder');
        $folders = [];
        $nodeIds = RequestHelper::get($request, 'nodes');
        $changeParents = RequestHelper::get($request, 'parent');

        $em = $this->doctrine->getManager();
        $repository = $this->getTreeRepository();

        foreach ($nodeIds as $id) {
            $folder = $repository->find($id);
            if ($folder instanceof AbstractNestedTreeEntity) {
                $folders[] = $folder;
            }
        }

        if (!empty($changeParents)) {
            foreach ($folders as $folder) {
                $newParentId = isset($changeParents[$folder->getId()]) ? $changeParents[$folder->getId()] : null;
                if ($newParentId) {
                    $parent = $repository->find($newParentId);
                    if ($parent) {
                        $folder->setParent($parent instanceof AbstractNestedTreeEntity ? $parent : null);
                    }
                }
            }
            $em->flush();
        }

        foreach ($folders as $folder) {
            $repository->moveDown($folder, true);
        }

        $em->flush();

        return new JsonResponse(
            [
                'Success' => 'done',
            ],
        );
    }

    /**
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws ModelManagerThrowable
     * @throws RuntimeException
     * @throws \Symfony\Component\Form\Exception\LogicException
     * @throws Exception
     * @throws ORMException
     */
    public function subCreateAction(Request $request): Response
    {
        $this->admin->checkAccess('create');
        $em = $this->doctrine->getManager();
        $repo = $this->getTreeRepository();

        $folder = $this->admin->getNewInstance();
        $this->admin->setSubject($folder);
        $form = $this->getNestedTreeAdmin()->getSubFormBuilder()->getForm();
        $form->setData($folder);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $submittedObject = $form->getData();

                $this->admin->checkAccess('create', $submittedObject);
                $newObject = $this->admin->create($submittedObject);
                $repo->save($newObject);
                $em->flush();
                $this->addFlash(
                    'sonata_flash_success',
                    $this->trans('kuma_admin_list.messages.add_success', [], 'messages'),
                );

                return new RedirectResponse(
                    $this->admin->generateUrl(
                        'list',
                        [
                            $this->admin->getIdParameter() => $newObject->getId(),
                        ],
                    ),
                );
            }
            $this->addFlash(
                'sonata_flash_error',
                $this->trans('kuma_admin_list.messages.add_error', [], 'messages'),
            );

            return new RedirectResponse(
                $this->admin->generateUrl(
                    'list',
                    [
                        $this->admin->getIdParameter() => $request->query->get('parent'),
                    ],
                ),
            );
        }

        return $this->render(
            '@HgabkaUtils/Admin/NestedTree/_addsub-modal.html.twig',
            [
                'admin' => $this->admin,
                'subform' => $form->createView(),
                'object' => $folder,
                'objectId' => $folder->getId(),
            ],
        );
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     * @throws LockException
     * @throws LogicException
     * @throws ModelManagerThrowable
     */
    public function deleteAction(Request $request): Response
    {
        $this->assertObjectExists($request, true);

        $id = RequestHelper::get($request, $this->admin->getIdParameter());
        $object = $this->admin->getObject($id);
        if (!$object instanceof NestedTreeEntityInterface) {
            throw $this->createNotFoundException(sprintf('unable to find the object with id: %s', $id));
        }

        $this->admin->checkAccess('delete', $object);

        $preResponse = $this->preDelete($request, $object);
        if (null !== $preResponse) {
            return $preResponse;
        }

        if (!$object->isDeleteable()) {
            $this->addFlash(
                'sonata_flash_error',
                $this->trans('kuma_admin_list.messages.delete_error', [], 'messages'),
            );

            return new RedirectResponse(
                $this->admin->generateUrl(
                    'list',
                    [
                        $this->admin->getIdParameter() => $id,
                    ],
                ),
            );
        }

        $parentObject = $object->getParent();

        try {
            $this->admin->delete($object);

            if ($this->isXmlHttpRequest($request)) {
                return $this->renderJson(['result' => 'ok'], Response::HTTP_OK, []);
            }

            $this->addFlash(
                'sonata_flash_success',
                $this->trans('kuma_admin_list.messages.delete_success', [], 'messages'),
            );
            $id = $parentObject ? $parentObject->getId() : null;
        } catch (ModelManagerException $e) {
            $this->handleModelManagerException($e);

            if ($this->isXmlHttpRequest($request)) {
                return $this->renderJson(['result' => 'error'], Response::HTTP_OK, []);
            }

            $this->addFlash(
                'sonata_flash_error',
                $this->trans('kuma_admin_list.messages.delete_error', [], 'messages'),
            );
        }

        return new RedirectResponse(
            $this->admin->generateUrl(
                'list',
                empty($id)
                    ? []
                    : [
                        $this->admin->getIdParameter() => $id,
                    ],
            ),
        );
    }

    /**
     * @throws LogicException
     *
     * @return NestedTreeAdmin<NestedTreeEntityInterface>
     */
    private function getNestedTreeAdmin(): NestedTreeAdmin
    {
        if (!$this->admin instanceof NestedTreeAdmin) {
            throw new LogicException('The nested tree controller belongs to a nested tree admin');
        }

        return $this->admin;
    }

    /**
     * @throws LogicException
     *
     * @return NestedTreeRepository<NestedTreeEntityInterface>
     */
    private function getTreeRepository(): NestedTreeRepository
    {
        $repository = $this->doctrine->getRepository($this->admin->getClass());
        if (!$repository instanceof NestedTreeRepository) {
            throw new LogicException('The entity of a nested tree admin needs the nested tree repository');
        }

        return $repository;
    }
}
