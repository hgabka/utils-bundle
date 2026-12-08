<?php

namespace Hgabka\UtilsBundle\Helper\Security\Acl;

use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManager;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;

use function is_object;

/**
 * Builds the SQL that selects the ids of the objects the current user may access with a given permission mask:
 * the common part of AclHelper and AclNativeHelper.
 *
 * @see https://gist.github.com/1363377
 */
readonly class PermittedAclIdsSqlBuilder
{
    public function __construct(
        private EntityManager $em,
        private TokenStorageInterface $tokenStorage,
        private RoleHierarchyInterface $roleHierarchy,
        private string $publicAccessRole,
    ) {
    }

    /**
     * This query works well with small offset, but if want to use it with large offsets please refer to the link on how to implement
     * http://www.scribd.com/doc/14683263/Efficient-Pagination-Using-MySQL
     * This will only check permissions on the first entity added in the from clause, it will not check permissions
     * By default the number of rows returned are 10 starting from 0.
     *
     * @throws Exception
     */
    public function build(int $mask, string $rootEntityClass): string
    {
        $aclConnection = $this->em->getConnection();
        $databasePrefix = is_file($aclConnection->getDatabase()) ? '' : $aclConnection->getDatabase() . '.';
        $rootEntity = '"' . str_replace('\\', '\\\\', $rootEntityClass) . '"';

        $token = $this->tokenStorage->getToken();
        $userRoles = [];
        $user = null;
        if (null !== $token) {
            $user = $token->getUser();
            $userRoles = $this->roleHierarchy->getReachableRoleNames($token->getRoleNames());
        }

        // Security context does not provide anonymous role automatically.
        $uR = ['"' . $this->publicAccessRole . '"'];

        foreach ($userRoles as $role) {
            // The reason we ignore this is because by default FOSUserBundle adds ROLE_USER for every user
            if ('ROLE_USER' !== $role) {
                $uR[] = '"' . $role . '"';
            }
        }
        $inString = implode(' OR s.identifier = ', array_unique($uR));

        if (is_object($user)) {
            $inString .= ' OR s.identifier = "' . str_replace(
                '\\',
                '\\\\',
                $user::class,
            ) . '-' . $user->getUserIdentifier() . '"';
        }

        return <<<SELECTQUERY
            SELECT DISTINCT o.object_identifier as id FROM {$databasePrefix}acl_object_identities as o
            INNER JOIN {$databasePrefix}acl_classes c ON c.id = o.class_id
            LEFT JOIN {$databasePrefix}acl_entries e ON (
                e.class_id = o.class_id AND (e.object_identity_id = o.id
                OR e.object_identity_id IS NULL)
            )
            LEFT JOIN {$databasePrefix}acl_security_identities s ON (
            s.id = e.security_identity_id
            )
            WHERE c.class_type = $rootEntity
            AND (s.identifier = $inString)
            AND e.mask & $mask > 0
            SELECTQUERY;
    }
}
