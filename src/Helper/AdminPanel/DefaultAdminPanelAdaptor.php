<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

readonly class DefaultAdminPanelAdaptor implements AdminPanelAdaptorInterface
{
    public function __construct(protected TokenStorageInterface $tokenStorage)
    {
    }

    /**
     * @return AdminPanelActionInterface[]
     */
    public function getAdminPanelActions(): array
    {
        return [
            $this->getLanguageChooserAction(),
            $this->getChangePasswordAction(),
            $this->getLogoutAction(),
        ];
    }

    protected function getLanguageChooserAction(): AdminPanelAction
    {
        return new AdminPanelAction(
            [],
            '',
            '',
            '@HgabkaUtilsBundle/AdminPanel/_language_chooser.html.twig',
        );
    }

    protected function getChangePasswordAction(): AdminPanelAction
    {
        $user = $this->tokenStorage->getToken()?->getUser();

        return new AdminPanelAction(
            [
                'path' => 'KunstmaanAdminBundle_user_change_password',
                'params' => ['id' => null !== $user && method_exists($user, 'getId') ? $user->getId() : null],
            ],
            ucfirst($user?->getUserIdentifier() ?? ''),
            'user',
        );
    }

    protected function getLogoutAction(): AdminPanelAction
    {
        return new AdminPanelAction(
            [
                'path' => 'admin_logout',
                'attrs' => ['id' => 'app__logout', 'title' => 'logout'],
            ],
            '',
            'sign-out',
        );
    }
}
