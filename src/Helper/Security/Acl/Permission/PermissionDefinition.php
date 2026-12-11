<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl\Permission;

use InvalidArgumentException;

/**
 * The PermissionDefinition object allows you to define the settings to be used by the ACL helper.
 */
class PermissionDefinition
{
    /** @var null|class-string */
    private ?string $entity = null;

    private ?string $alias = null;

    /** @var array<mixed> */
    private array $permissions = [];

    /**
     * Construct the PermissionDefinition.
     *
     * @param array<mixed>      $permissions Set of permissions (strings)
     * @param null|class-string $entity      Class name of entity for which to check permissions
     * @param null|string       $alias       DQL alias of entity table
     *
     * @throws InvalidArgumentException
     */
    public function __construct(array $permissions, ?string $entity = null, ?string $alias = null)
    {
        $this->setPermissions($permissions);
        $this->entity = $entity;
        $this->alias = $alias;
    }

    /**
     * Set alias.
     */
    public function setAlias(?string $alias): void
    {
        $this->alias = $alias;
    }

    /**
     * Get alias.
     */
    public function getAlias(): ?string
    {
        return $this->alias;
    }

    /**
     * Set entity.
     *
     * @param null|class-string $entity
     */
    public function setEntity(?string $entity): void
    {
        $this->entity = $entity;
    }

    /**
     * Get entity.
     *
     * @return null|class-string
     */
    public function getEntity(): ?string
    {
        return $this->entity;
    }

    /**
     * Set permissions.
     *
     * @param array<mixed> $permissions
     *
     * @throws InvalidArgumentException
     */
    public function setPermissions(array $permissions): void
    {
        if (empty($permissions)) {
            throw new InvalidArgumentException('You have to provide at least one permission!');
        }
        $this->permissions = $permissions;
    }

    /**
     * Get permissions.
     *
     * @return array<mixed>
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }
}
