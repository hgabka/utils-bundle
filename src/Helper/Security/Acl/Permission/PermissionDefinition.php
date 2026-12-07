<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl\Permission;

use InvalidArgumentException;

/**
 * The PermissionDefinition object allows you to define the settings to be used by the ACL helper.
 */
class PermissionDefinition
{
    /**
     * @var string
     */
    private $entity;

    /**
     * @var string
     */
    private $alias;

    /**
     * @var array
     */
    private $permissions = [];

    /**
     * Construct the PermissionDefinition.
     *
     * @param array       $permissions Set of permissions (strings)
     * @param null|string $entity      Class name of entity for which to check permissions
     * @param null|string $alias       DQL alias of entity table
     *
     * @throws InvalidArgumentException
     */
    public function __construct(array $permissions, $entity = null, $alias = null)
    {
        $this->setPermissions($permissions);
        $this->entity = $entity;
        $this->alias = $alias;
    }

    /**
     * Set alias.
     *
     * @param string $alias
     */
    public function setAlias(?string $alias): void
    {
        $this->alias = $alias;
    }

    /**
     * Get alias.
     *
     * @return string|null
     */
    public function getAlias(): ?string
    {
        return $this->alias;
    }

    /**
     * Set entity.
     *
     * @param string $entity
     */
    public function setEntity(?string $entity): void
    {
        $this->entity = $entity;
    }

    /**
     * Get entity.
     *
     * @return string|null
     */
    public function getEntity(): ?string
    {
        return $this->entity;
    }

    /**
     * Set permissions.
     *
     * @throws InvalidArgumentException
     */
    public function setPermissions(array $permissions): void
    {
        if (!\is_array($permissions) || empty($permissions)) {
            throw new InvalidArgumentException('You have to provide at least one permission!');
        }
        $this->permissions = $permissions;
    }

    /**
     * Get permissions.
     *
     * @return array
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }
}
