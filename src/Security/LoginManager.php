<?php

namespace Hgabka\UtilsBundle\Security;

use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\HttpFoundation\Exception\SessionNotFoundException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\Security\Http\SecurityEvents;
use Symfony\Component\Security\Http\Session\SessionAuthenticationStrategyInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

readonly class LoginManager
{
    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private RequestStack $requestStack,
        private EventDispatcherInterface $eventDispatcher,
        private SessionAuthenticationStrategyInterface $sessionStrategy,
        private FirewallMap $firewallMap,
    ) {
    }

    public function getFirewallConfig(): ?FirewallConfig
    {
        $request = $this->requestStack->getCurrentRequest();

        if (!$request) {
            return null;
        }

        return $this->firewallMap->getFirewallConfig($request);
    }

    /**
     * @throws SessionNotFoundException
     */
    public function loginUser(UserInterface $user, string $firewallName): void
    {
        $currentFirewallName = $this->getFirewallConfig()?->getName();
        $token = new UsernamePasswordToken($user, $firewallName, $user->getRoles());
        $request = $this->requestStack->getCurrentRequest();

        if (null === $currentFirewallName || $firewallName === $currentFirewallName) {
            $this->tokenStorage->setToken($token);
            if (null !== $request) {
                $this->sessionStrategy->onAuthentication($request, $token);
                $event = new InteractiveLoginEvent($request, $token);
                $this->eventDispatcher->dispatch($event, SecurityEvents::INTERACTIVE_LOGIN);
            }
        } else {
            if (null !== $request) {
                $request->getSession()->set('_security_' . $firewallName, serialize($token));
            }
        }
    }
}
