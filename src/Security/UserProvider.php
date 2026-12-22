<?php

namespace Hgabka\UtilsBundle\Security;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\UtilsBundle\Model\UserInterface as BundleUserInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

use function is_subclass_of;

/**
 * @implements UserProviderInterface<UserInterface>
 */
final readonly class UserProvider implements UserProviderInterface
{
    /**
     * @param class-string $userClass
     */
    public function __construct(private EntityManagerInterface $entityManager, private string $userClass)
    {
    }

    /**
     * @throws AuthenticationException
     */
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        return $this->loadUserByUsername($identifier);
    }

    /**
     * @throws AuthenticationException
     */
    public function loadUserByUsername(string $username): UserInterface
    {
        $user = $this->findOneUserBy(['username' => $username]);

        if (!$user) {
            throw new AuthenticationException(sprintf('User with "%s" username does not exist.', $username));
        }

        return $user;
    }

    /**
     * @throws AuthenticationException
     */
    public function refreshUser(UserInterface $user): UserInterface
    {
        assert($user instanceof BundleUserInterface);

        if (null === $reloadedUser = $this->findOneUserBy(['id' => $user->getId()])) {
            throw new AuthenticationException(sprintf('User with ID "%s" could not be reloaded.', $user->getId()));
        }

        return $reloadedUser;
    }

    public function supportsClass(string $class): bool
    {
        return $this->userClass === $class || is_subclass_of($class, $this->userClass);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function findOneUserBy(array $options): ?UserInterface
    {
        $user = $this->entityManager->getRepository($this->userClass)->findOneBy($options);

        return $user instanceof UserInterface ? $user : null;
    }
}
