<?php

namespace Hgabka\UtilsBundle\Model;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use Hgabka\UtilsBundle\Util\PasswordUpdater;

/**
 * Abstract User Manager implementation which can be used as base class for your
 * concrete manager.
 *
 * @author Johannes M. Schmitt <schmittjoh@gmail.com>
 */
class UserManager implements UserManagerInterface
{
    private ?string $userClass = null;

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
    public function createUser(): object
    {
        $class = $this->getClass();
        $user = new $class();

        return $user;
    }

    /**
     * {@inheritdoc}
     */
    public function findUserByEmail(string $email): ?object
    {
        return $this->findUserBy(['email' => $email]);
    }

    /**
     * {@inheritdoc}
     */
    public function findUserByUsername(string $username): ?object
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
    public function findUserByConfirmationToken(string $token): ?object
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
     */
    public function findUserBy(array $criteria): ?object
    {
        return $this->getRepository()->findOneBy($criteria);
    }

    /**
     * {@inheritdoc}
     */
    public function findUsers(): array
    {
        return $this->getRepository()->findAll();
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

    /**
     * @return PasswordUpdaterInterface
     */
    protected function getPasswordUpdater(): PasswordUpdater
    {
        return $this->passwordUpdater;
    }

    /**
     * @return ObjectRepository
     */
    protected function getRepository(): \Doctrine\ORM\EntityRepository
    {
        return $this->entityManager->getRepository($this->getClass());
    }
}
