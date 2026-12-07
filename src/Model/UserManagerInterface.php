<?php

namespace Hgabka\UtilsBundle\Model;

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
     * @param string $username
     *
     * @return null|UserInterface
     */
    public function findUserByUsername($username): ?object;

    /**
     * Finds a user by its email.
     *
     * @param string $email
     *
     * @return null|UserInterface
     */
    public function findUserByEmail($email): ?object;

    /**
     * Finds a user by its username or email.
     *
     * @param string $usernameOrEmail
     *
     * @return null|UserInterface
     */
    public function findUserByUsernameOrEmail($usernameOrEmail): ?UserInterface;

    /**
     * Finds a user by its confirmationToken.
     *
     * @param string $token
     *
     * @return null|UserInterface
     */
    public function findUserByConfirmationToken($token): ?object;

    /**
     * Returns a collection with all user instances.
     *
     * @return \Traversable
     */
    public function findUsers(): array;

    /**
     * Returns the user's fully qualified class name.
     *
     * @return string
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
