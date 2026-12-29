<?php

namespace Hgabka\UtilsBundle\Tests\Command;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\UtilsBundle\Command\ApplyAclCommand;
use Hgabka\UtilsBundle\Entity\AclChangeset;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionAdmin;
use Hgabka\UtilsBundle\Helper\Shell\Shell;
use Hgabka\UtilsBundle\Repository\AclChangesetRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @coversNothing
 */
class ApplyAclCommandTest extends TestCase
{
    public function testNothingHappensWhileAnotherChangesetIsRunning(): void
    {
        $running = new AclChangeset();
        $running->setPid(1234);
        $running->setStatus(AclChangeset::STATUS_RUNNING);

        $repository = $this->createMock(AclChangesetRepository::class);
        $repository->method('findRunningChangeset')->willReturn($running);
        // the new changesets must not be touched while the other process is alive
        $repository->expects($this->never())->method('findNewChangeset');

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        $shell = $this->createStub(Shell::class);
        $shell->method('isRunning')->willReturn(true);

        $tester = new CommandTester(new ApplyAclCommand($entityManager, $shell, $this->createStub(PermissionAdmin::class)));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSame(AclChangeset::STATUS_RUNNING, $running->getStatus());
    }

    public function testTheChangesetOfADeadProcessFailsAndTheNewOnesAreApplied(): void
    {
        $running = new AclChangeset();
        $running->setPid(1234);
        $running->setStatus(AclChangeset::STATUS_RUNNING);

        $repository = $this->createMock(AclChangesetRepository::class);
        $repository->method('findRunningChangeset')->willReturn($running);
        $repository->expects($this->once())->method('findNewChangeset')->willReturn(null);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);

        $shell = $this->createStub(Shell::class);
        $shell->method('isRunning')->willReturn(false);

        $tester = new CommandTester(new ApplyAclCommand($entityManager, $shell, $this->createStub(PermissionAdmin::class)));

        $this->assertSame(Command::SUCCESS, $tester->execute([]));
        $this->assertSame(AclChangeset::STATUS_FAILED, $running->getStatus());
    }
}
