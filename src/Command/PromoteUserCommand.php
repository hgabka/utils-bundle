<?php

namespace Hgabka\UtilsBundle\Command;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\UtilsBundle\Util\UserManipulator;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'hgabka:backend-user:promote', description: 'Promotes a user by adding a role', hidden: false)]
class PromoteUserCommand extends RoleCommand
{
    protected function configure(): void
    {
        parent::configure();

        $this
            ->setHelp(
                <<<'EOT'
                    The <info>hgabka:backend-user:promote</info> command promotes a user by adding a role
                    EOT
            );
    }

    /**
     * {@inheritdoc}
     *
     * @throws InvalidArgumentException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     * @throws RuntimeException
     */
    protected function executeRoleCommand(UserManipulator $manipulator, OutputInterface $output, string $username, bool $super, string $role): void
    {
        if ($super) {
            $manipulator->promote($username);
            $output->writeln(sprintf('User "%s" has been promoted as a super administrator. This change will not apply until the user logs out and back in again.', $username));
        } else {
            if ($manipulator->addRole($username, $role)) {
                $output->writeln(sprintf('Role "%s" has been added to user "%s". This change will not apply until the user logs out and back in again.', $role, $username));
            } else {
                $output->writeln(sprintf('User "%s" did already have "%s" role.', $username, $role));
            }
        }
    }
}
