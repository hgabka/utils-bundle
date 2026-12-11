<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl\Permission;

use Symfony\Component\Security\Acl\Permission\PermissionMapInterface as BasePermissionMapInterface;

/**
 * Interface which defines a basic Kunstmaan PermissionMap.
 */
interface PermissionMapInterface extends BasePermissionMapInterface
{
    /**
     * Returns an array of permissions.
     *
     * @return array<mixed>
     */
    public function getPossiblePermissions(): array;
}
