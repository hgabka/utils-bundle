<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl\Permission;

use Symfony\Component\Security\Acl\Permission\MaskBuilderInterface;
use Symfony\Component\Security\Acl\Permission\MaskBuilderRetrievalInterface;

/**
 * PermissionMap which stores all the possible permissions, this is based on the BasicPermissionMap.
 */
class PermissionMap implements PermissionMapInterface, MaskBuilderRetrievalInterface
{
    public const string PERMISSION_VIEW = 'VIEW';
    public const string PERMISSION_EDIT = 'EDIT';
    public const string PERMISSION_DELETE = 'DELETE';
    public const string PERMISSION_PUBLISH = 'PUBLISH';
    public const string PERMISSION_UNPUBLISH = 'UNPUBLISH';

    /** @var array<mixed> */
    private array $map = [
        self::PERMISSION_VIEW => [
            MaskBuilder::MASK_VIEW,
        ],

        self::PERMISSION_EDIT => [
            MaskBuilder::MASK_EDIT,
        ],
        self::PERMISSION_DELETE => [
            MaskBuilder::MASK_DELETE,
        ],

        self::PERMISSION_PUBLISH => [
            MaskBuilder::MASK_PUBLISH,
        ],

        self::PERMISSION_UNPUBLISH => [
            MaskBuilder::MASK_UNPUBLISH,
        ],
    ];

    /**
     * Returns an array of bitmasks.
     *
     * The security identity must have been granted access to at least one of
     * these bitmasks.
     *
     * @param string      $permission The permission
     * @param null|object $object     The object
     *
     * @return null|array<mixed> may return null if permission/object combination is not supported
     */
    public function getMasks(mixed $permission, mixed $object): ?array
    {
        if (!isset($this->map[$permission])) {
            return null;
        }

        return $this->map[$permission];
    }

    /**
     * Whether this map contains the given permission.
     *
     * @param mixed $permission
     */
    public function contains(mixed $permission): bool
    {
        return isset($this->map[$permission]);
    }

    /**
     * Returns the array of permissions.
     *
     * @return array<mixed>
     */
    public function getPossiblePermissions(): array
    {
        return array_keys($this->map);
    }

    /**
     * Returns a new instance of the MaskBuilder used in the permissionMap.
     */
    public function getMaskBuilder(): MaskBuilderInterface
    {
        return new MaskBuilder();
    }
}
