<?php

namespace Hgabka\UtilsBundle\Util;

use Hgabka\UtilsBundle\Model\UserInterface;
use RuntimeException;
use Symfony\Component\PasswordHasher\Exception\InvalidPasswordException;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

/**
 * Class updating the hashed password in the user when there is a new password.
 *
 * @author Christophe Coevoet <stof@notk.org>
 */
readonly class PasswordUpdater implements PasswordUpdaterInterface
{
    public function __construct(private PasswordHasherFactoryInterface $hasherFactory)
    {
    }

    /**
     * @throws InvalidPasswordException
     * @throws RuntimeException
     */
    public function hashPassword(UserInterface $user): void
    {
        $plainPassword = $user->getPlainPassword();

        if ('' === $plainPassword || null === $plainPassword) {
            return;
        }

        $hasher = $this->hasherFactory->getPasswordHasher($user::class);
        $hashedPassword = $hasher->hash($plainPassword);
        $user->setPassword($hashedPassword);
        $user->eraseCredentials();
    }
}
