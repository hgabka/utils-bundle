<?php

namespace Hgabka\UtilsBundle\Tests\Helper\Security;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Hgabka\UtilsBundle\Helper\Security\Acl\AclNativeHelper;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionDefinition;
use Hgabka\UtilsBundle\Helper\Security\Acl\PermittedAclIdsSqlBuilder;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Role\RoleHierarchy;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * @coversNothing
 */
class AclHelperTest extends TestCase
{
    public function testAnonymousUserGetsOnlyThePublicAccessRole(): void
    {
        $builder = new PermittedAclIdsSqlBuilder($this->em(), $this->storage(), new RoleHierarchy([]), 'IS_AUTHENTICATED_ANONYMOUSLY');

        $sql = $builder->build(1, 'App\\Entity\\Page');

        $this->assertStringContainsString('FROM portfolio.acl_object_identities as o', $sql);
        $this->assertStringContainsString('c.class_type = "App\\\\Entity\\\\Page"', $sql);
        $this->assertStringContainsString('(s.identifier = "IS_AUTHENTICATED_ANONYMOUSLY")', $sql);
        $this->assertStringContainsString('e.mask & 1 > 0', $sql);
    }

    public function testRolesAndTheUserIdentifierAreIncluded(): void
    {
        $builder = new PermittedAclIdsSqlBuilder(
            $this->em(),
            $this->storage(['ROLE_USER', 'ROLE_EDITOR']),
            new RoleHierarchy(['ROLE_EDITOR' => ['ROLE_VIEWER']]),
            'PUBLIC',
        );

        $sql = $builder->build(5, 'App\\Entity\\Page');

        $this->assertStringContainsString('s.identifier = "PUBLIC" OR s.identifier = "ROLE_EDITOR" OR s.identifier = "ROLE_VIEWER"', $sql);
        $this->assertStringNotContainsString('"ROLE_USER"', $sql);
        $this->assertStringContainsString('OR s.identifier = "Symfony\\\\Component\\\\Security\\\\Core\\\\User\\\\InMemoryUser-jane"', $sql);
        $this->assertStringContainsString('e.mask & 5 > 0', $sql);
    }

    public function testTheNativeHelperJoinsThePermittedIds(): void
    {
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('getSingleIdentifierColumnName')->willReturn('id');
        $connection = $this->createStub(Connection::class);
        $connection->method('getDatabase')->willReturn('portfolio');
        $em = $this->createStub(EntityManager::class);
        $em->method('getConnection')->willReturn($connection);
        $em->method('getClassMetadata')->willReturn($metadata);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects($this->once())->method('join')->with(
            'n',
            $this->stringContains('acl_object_identities'),
            'perms_',
            'perms_.id = n.id',
        )->willReturnSelf();

        $helper = new AclNativeHelper($em, $this->storage(), new RoleHierarchy([]), 'PUBLIC');

        $this->assertSame($queryBuilder, $helper->apply($queryBuilder, new PermissionDefinition(['view'], stdClass::class, 'n')));
    }

    private function em(): EntityManager
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('getDatabase')->willReturn('portfolio');

        $em = $this->createStub(EntityManager::class);
        $em->method('getConnection')->willReturn($connection);

        return $em;
    }

    private function storage(?array $roles = null): TokenStorage
    {
        $storage = new TokenStorage();
        if (null !== $roles) {
            $storage->setToken(new UsernamePasswordToken(new InMemoryUser('jane', null, $roles), 'main', $roles));
        }

        return $storage;
    }
}
