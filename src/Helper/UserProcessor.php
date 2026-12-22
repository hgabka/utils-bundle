<?php

namespace Hgabka\UtilsBundle\Helper;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Adds the user information to the context of the record which will be logged.
 */
class UserProcessor
{
    private ?UserInterface $user = null;

    /** @var array<string, mixed> */
    private array $record = [];

    /**
     * Use container else we have a continous loop in our dependency.
     */
    public function __construct(private readonly ContainerInterface $container)
    {
    }

    /**
     * @param array<string, mixed> $record
     *
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     *
     * @return array<string, mixed>
     */
    public function processRecord(array $record): array
    {
        if (null === $this->user) {
            $securityTokenStorage = $this->container->get('security.token_storage');
            $user = $securityTokenStorage instanceof TokenStorageInterface ? $securityTokenStorage->getToken()?->getUser() : null;

            if (null !== $user) {
                $this->user = $user;
                $this->record['extra']['user']['username'] = $user->getUserIdentifier();
                $this->record['extra']['user']['roles'] = $user->getRoles();
                // the flags of the accounts are known only by the user classes that have them
                foreach (['is_account_non_expired' => 'isAccountNonExpired', 'is_account_non_locked' => 'isAccountNonLocked', 'is_credentials_non_expired' => 'isCredentialsNonExpired', 'is_enabled' => 'isEnabled'] as $key => $method) {
                    if (method_exists($user, $method)) {
                        $this->record['extra']['user'][$key] = $user->{$method}();
                    }
                }
            }
        }

        return array_merge($record, $this->record);
    }
}
