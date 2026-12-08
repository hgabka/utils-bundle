<?php

namespace Hgabka\UtilsBundle\Helper\Security\OAuth;

use Doctrine\ORM\EntityManagerInterface;

class OAuthUserCreator implements OAuthUserCreatorInterface
{
    private ?array $hostedDomains = null;

    private ?string $userClass = null;

    /**
     * OAuthUserCreator constructor.
     *
     * @param mixed $hostedDomains
     * @param mixed $userClass
     */
    public function __construct(
        private EntityManagerInterface $em,
        ?array $hostedDomains,
        ?string $userClass,
        private OAuthUserFinderInterface $userFinder,
    ) {
        $this->hostedDomains = $hostedDomains;
        $this->userClass = $userClass;
    }

    /**
     * {@inheritdoc}
     */
    public function getOrCreateUser($email, $googleId)
    {
        if ($this->isConfiguredDomain($email)) {
            $user = $this->userFinder->findUserByGoogleSignInData($email, $googleId);

            if (!$user instanceof $this->userClass) {
                // User not present in database, create new one
                /** @var User $user */
                $user = new $this->userClass();
                $user->setUsername($email);
                $user->setEmail($email);
                $user->setPlainPassword($googleId . $email . time());
                $user->setEnabled(true);
                $user->setAdminLocale('en');
                $user->setPasswordChanged(true);
            }

            foreach ($this->getAccessLevels($email) as $accessLevel) {
                $user->addRole($accessLevel);
            }
            $user->setGoogleId($googleId);

            // Persist
            $this->em->persist($user);
            $this->em->flush();
        }

        return $user ?? null;
    }

    /**
     * This method returns the access level coupled with the domain of the given email
     * If the given domain name has not been configured this function will return null.
     *
     * @return null|string[]
     */
    private function getAccessLevels(string $email)
    {
        foreach ($this->hostedDomains as $hostedDomain) {
            if (preg_match('/' . $hostedDomain['domain_name'] . '$/', $email)) {
                return $hostedDomain['access_levels'];
            }
        }

        return null;
    }

    /**
     * This method returns wether a domain for the given email has been configured.
     */
    private function isConfiguredDomain(string $email): bool
    {
        foreach ($this->hostedDomains as $hostedDomain) {
            if (preg_match('/' . $hostedDomain['domain_name'] . '$/', $email)) {
                return true;
            }
        }

        return false;
    }
}
