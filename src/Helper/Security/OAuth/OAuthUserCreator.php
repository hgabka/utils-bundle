<?php

namespace Hgabka\UtilsBundle\Helper\Security\OAuth;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\UtilsBundle\Model\AbstractUser;
use LogicException;

readonly class OAuthUserCreator implements OAuthUserCreatorInterface
{
    /**
     * @param null|list<array{domain_name: string, access_levels: list<string>}> $hostedDomains
     * @param class-string                                                       $userClass
     */
    public function __construct(
        private EntityManagerInterface $em,
        private ?array $hostedDomains,
        private string $userClass,
        private OAuthUserFinderInterface $userFinder,
    ) {
    }

    /**
     * {@inheritdoc}
     *
     * @throws LogicException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function getOrCreateUser(mixed $email, mixed $googleId)
    {
        if ($this->isConfiguredDomain($email)) {
            $user = $this->userFinder->findUserByGoogleSignInData($email, $googleId);

            if (!$user instanceof $this->userClass) {
                // User not present in database, create new one
                $user = new $this->userClass();
                if (!$user instanceof AbstractUser) {
                    throw new LogicException(sprintf('The user class "%s" has to extend "%s"', $this->userClass, AbstractUser::class));
                }
                $user->setUsername($email);
                $user->setEmail($email);
                $user->setPlainPassword($googleId . $email . time());
                $user->setEnabled(true);
                // the settings of the user classes that have them
                foreach (['setAdminLocale' => 'en', 'setPasswordChanged' => true] as $setter => $value) {
                    if (method_exists($user, $setter)) {
                        $user->{$setter}($value);
                    }
                }
            }

            if (!$user instanceof AbstractUser) {
                throw new LogicException(sprintf('The user class "%s" has to extend "%s"', $this->userClass, AbstractUser::class));
            }

            foreach ($this->getAccessLevels($email) ?? [] as $accessLevel) {
                $user->addRole($accessLevel);
            }
            if (method_exists($user, 'setGoogleId')) {
                $user->setGoogleId($googleId);
            }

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
    private function getAccessLevels(string $email): ?array
    {
        foreach ($this->hostedDomains ?? [] as $hostedDomain) {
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
        return array_any($this->hostedDomains ?? [], static fn (array $hostedDomain): bool => (bool) preg_match('/' . $hostedDomain['domain_name'] . '$/', $email));
    }
}
