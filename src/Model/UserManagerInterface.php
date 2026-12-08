<?php

namespace Hgabka\UtilsBundle\Model;

use Traversable;

/**
 * Interface to be implemented by user managers. This adds an additional level
 */
interface UserManagerInterface
{
    /**
     * Creates an empty user instance.
     *
     * @return UserInterface
     */
    public function createUser(): object;

    /**
     * Deletes a user.
     */
    public function deleteUser(UserInterface $user): void;

    /**
     * Finds one user by the given criteria.
     *
     * @return null|UserInterface
     */
    public function findUserBy(array $criteria): ?object;

    /**
     * Find a user by its username.
     *
     *
     * @return null|UserInterface
     */
    public function findUserByUsername(string $username): ?object;

    /**
     * Finds a user by its email.
     *
     *
     * @return null|UserInterface
     */
    public function findUserByEmail(string $email): ?object;

    /**
     * Finds a user by its username or email.
     */
    public function findUserByUsernameOrEmail(string $usernameOrEmail): ?UserInterface;

    /**
     * Finds a user by its confirmationToken.
     *
     *
     * @return null|UserInterface
     */
    public function findUserByConfirmationToken(string $token): ?object;

    /**
     * Returns a collection with all user instances.
     *
     * @return Traversable
     */
    public function findUsers(): array;

    /**
     * Returns the user's fully qualified class name.
     */
    public function getClass(): string;

    /**
     * Reloads a user.
     */
    public function reloadUser(UserInterface $user): void;

    /**
     * Updates a user.
     */
    public function updateUser(UserInterface $user): void;

    /**
     * Updates a user password if a plain password is set.
     */
    public function updatePassword(UserInterface $user): void;
}
