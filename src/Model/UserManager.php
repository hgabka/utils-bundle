<?php

namespace Hgabka\UtilsBundle\Model;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Hgabka\UtilsBundle\Util\PasswordUpdater;
use LogicException;

/**
 * Abstract User Manager implementation which can be used as base class for your
 * concrete manager.
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
class UserManager implements UserManagerInterface
{
    /** @var null|class-string */
    private ?string $userClass = null;

    /**
     * @param class-string $userClass
     */
    public function __construct(
        private PasswordUpdater $passwordUpdater,
        private EntityManagerInterface $entityManager,
        string $userClass,
    ) {
        $this->userClass = $userClass;
    }

    /**
     * {@inheritdoc}
     */
    public function createUser(): UserInterface
    {
        $class = $this->getClass();
        $user = new $class();
        if (!$user instanceof UserInterface) {
            throw new LogicException(sprintf('The user class "%s" has to implement "%s"', $class, UserInterface::class));
        }

        return $user;
    }

    /**
     * {@inheritdoc}
     */
    public function findUserByEmail(string $email): ?UserInterface
    {
        return $this->findUserBy(['email' => $email]);
    }

    /**
     * {@inheritdoc}
     */
    public function findUserByUsername(string $username): ?UserInterface
    {
        return $this->findUserBy(['username' => $username]);
    }

    /**
     * {@inheritdoc}
     */
    public function findUserByUsernameOrEmail(string $usernameOrEmail): ?UserInterface
    {
        if (preg_match('/^.+\@\S+\.\S+$/', $usernameOrEmail)) {
            $user = $this->findUserByEmail($usernameOrEmail);
            if (null !== $user) {
                return $user;
            }
        }

        return $this->findUserByUsername($usernameOrEmail);
    }

    /**
     * {@inheritdoc}
     */
    public function findUserByConfirmationToken(string $token): ?UserInterface
    {
        return $this->findUserBy(['confirmationToken' => $token]);
    }

    /**
     * {@inheritdoc}
     */
    public function updatePassword(UserInterface $user): void
    {
        $this->passwordUpdater->hashPassword($user);
    }

    /**
     * {@inheritdoc}
     */
    public function deleteUser(UserInterface $user): void
    {
        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }

    /**
     * {@inheritdoc}
     */
    public function getClass(): string
    {
        if (str_contains($this->userClass, ':')) {
            $metadata = $this->entityManager->getClassMetadata($this->userClass);
            $this->userClass = $metadata->getName();
        }

        return $this->userClass;
    }

    /**
     * {@inheritdoc}
     *
     * @param array<string, mixed> $criteria
     */
    public function findUserBy(array $criteria): ?UserInterface
    {
        $user = $this->getRepository()->findOneBy($criteria);

        return $user instanceof UserInterface ? $user : null;
    }

    /**
     * {@inheritdoc}
     */
    public function findUsers(): array
    {
        return array_values(array_filter($this->getRepository()->findAll(), static fn (object $user): bool => $user instanceof UserInterface));
    }

    /**
     * {@inheritdoc}
     */
    public function reloadUser(UserInterface $user): void
    {
        $this->entityManager->refresh($user);
    }

    /**
     * {@inheritdoc}
     */
    public function updateUser(UserInterface $user, bool $andFlush = true): void
    {
        $this->updatePassword($user);

        $this->entityManager->persist($user);
        if ($andFlush) {
            $this->entityManager->flush();
        }
    }

    protected function getPasswordUpdater(): PasswordUpdater
    {
        return $this->passwordUpdater;
    }

    /**
     * @return EntityRepository<object>
     */
    protected function getRepository(): EntityRepository
    {
        /** @var class-string $class */
        $class = $this->getClass();

        return $this->entityManager->getRepository($class);
    }
}
