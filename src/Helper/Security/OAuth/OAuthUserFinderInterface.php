<?php

namespace Hgabka\UtilsBundle\Helper\Security\OAuth;

/**
 * Interface OAuthUserFinderInterface.
 */
interface OAuthUserFinderInterface
{
    /**
     * Tries to find a user in database based on email and googleId fields.
     * Returns null when nothing has been found.
     *
     * @param mixed $email
     * @param mixed $googleId
     *
     * @return mixed AbstractUser Implementation
     */
    public function findUserByGoogleSignInData(mixed $email, mixed $googleId);
}
