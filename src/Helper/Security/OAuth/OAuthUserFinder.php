<?php

namespace Hgabka\UtilsBundle\Helper\Security\OAuth;

use Doctrine\ORM\EntityManagerInterface;

readonly class OAuthUserFinder implements OAuthUserFinderInterface
{
    /**
     * @param class-string $userClass
     */
    public function __construct(private EntityManagerInterface $em, private string $userClass)
    {
    }

    /**
     * {@inheritdoc}
     */
    public function findUserByGoogleSignInData(mixed $email, mixed $googleId)
    {
        $repository = $this->em->getRepository($this->userClass);

        // Check if already logged in before via Google auth
        $user = $repository->findOneBy(['googleId' => $googleId]);

        if (null === $user) {
            // Check if Email was already present in database but not logged in via Google auth
            $user = $repository->findOneBy(['email' => $email]);

            if (null === $user) {
                // Last chance try looking for email address in username field
                $user = $repository->findOneBy(['username' => $email]);
            }
        }

        return $user;
    }
}
