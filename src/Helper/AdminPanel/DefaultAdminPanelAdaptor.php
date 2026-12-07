<?php

namespace Hgabka\UtilsBundle\Helper\AdminPanel;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DefaultAdminPanelAdaptor implements AdminPanelAdaptorInterface
{
    /**
     * @var TokenStorageInterface
     */
    protected $tokenStorage;

    public function __construct(TokenStorageInterface $tokenStorage)
    {
        $this->tokenStorage = $tokenStorage;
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

    protected function getLanguageChooserAction(): \Hgabka\UtilsBundle\Helper\AdminPanel\AdminPanelAction
    {
        return new AdminPanelAction(
            [],
            '',
            '',
            '@HgabkaUtilsBundle/AdminPanel/_language_chooser.html.twig'
        );
    }

    protected function getChangePasswordAction(): \Hgabka\UtilsBundle\Helper\AdminPanel\AdminPanelAction
    {
        $user = $this->tokenStorage->getToken()->getUser();

        return new AdminPanelAction(
            [
                'path' => 'KunstmaanAdminBundle_user_change_password',
                'params' => ['id' => $user->getId()],
            ],
            ucfirst($user->getUsername()),
            'user'
        );
    }

    protected function getLogoutAction(): \Hgabka\UtilsBundle\Helper\AdminPanel\AdminPanelAction
    {
        return new AdminPanelAction(
            [
                'path' => 'admin_logout',
                'attrs' => ['id' => 'app__logout', 'title' => 'logout'],
            ],
            '',
            'sign-out'
        );
    }
}
