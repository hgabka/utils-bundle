<?php

namespace Hgabka\UtilsBundle\Command;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\UtilsBundle\Entity\AclChangeset;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionAdmin;
use Hgabka\UtilsBundle\Helper\Shell\Shell;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Security\Acl\Exception\AclAlreadyExistsException;

/**
 * Symfony CLI command to apply the {@link AclChangeSet} with status {@link AclChangeSet::STATUS_NEW} to their entities.
 */
#[AsCommand(name: 'hgabka:acl:apply', description: 'Applies ACL changeset', hidden: false)]
class ApplyAclCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Shell $shellHelper,
        private readonly PermissionAdmin $permissionAdmin,
    ) {
        parent::__construct();
    }

    /**
     * Configures the command.
     */
    protected function configure(): void
    {
        parent::configure();

        $this
             ->setHelp('The <info>hgabka:acl:apply</info> can be used to apply an ACL changeset recursively, changesets are fetched from the database.');
    }

    /**
     * Apply the {@link AclChangeSet} with status {@link AclChangeSet::STATUS_NEW} to their entities.
     *
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     * @throws AclAlreadyExistsException
     * @throws InvalidArgumentException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Check if another ACL apply process is currently running & do nothing if it is
        if ($this->isRunning()) {
            return Command::SUCCESS;
        }
        // @var AclChangesetRepository $aclRepo
        $aclRepo = $this->entityManager->getRepository(AclChangeset::class);
        do {
            // @var AclChangeset $changeset
            $changeset = $aclRepo->findNewChangeset();
            if (null === $changeset) {
                break;
            }
            $changeset->setPid(getmypid() ?: null);
            $changeset->setStatus(AclChangeset::STATUS_RUNNING);
            $this->entityManager->persist($changeset);
            $this->entityManager->flush();

            $refEntityName = $changeset->getRefEntityName();
            $entity = null !== $refEntityName && class_exists($refEntityName) ? $this->entityManager->getRepository($refEntityName)->find($changeset->getRefId()) : null;
            if ($entity instanceof EntityInterface) {
                $this->permissionAdmin->applyAclChangeset($entity, $changeset->getChangeset());
                $changeset->setStatus(AclChangeset::STATUS_FINISHED);
            } else {
                // the entity of the changeset does not exist any more
                $changeset->setStatus(AclChangeset::STATUS_FAILED);
            }
            $this->entityManager->persist($changeset);
            $this->entityManager->flush();

            $hasPending = $aclRepo->hasPendingChangesets();
        } while ($hasPending);

        return Command::SUCCESS;
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    private function isRunning(): bool
    {
        // Check if we have records in running state, if so read PID & check if process is active
        // @var AclChangeset $runningAclChangeset
        $runningAclChangeset = $this->entityManager->getRepository(AclChangeset::class)->findRunningChangeset();
        if (null !== $runningAclChangeset) {
            // Found running process, check if PID is still running
            if (!$this->shellHelper->isRunning($runningAclChangeset->getPid())) {
                // PID not running, process probably failed...
                $runningAclChangeset->setStatus(AclChangeset::STATUS_FAILED);
                $this->entityManager->persist($runningAclChangeset);
                $this->entityManager->flush();
            } else {
                return true;
            }
        }

        return false;
    }
}
