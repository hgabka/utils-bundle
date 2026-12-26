<?php

namespace Hgabka\UtilsBundle\EventListener;

use InvalidArgumentException;
use Sonata\AdminBundle\Event\ConfigureMenuEvent;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * The system information in the menu: among the settings if there are any, otherwise on its own.
 */
readonly class SystemInfoMenuListener
{
    public function __construct(
        private Security $security,
        private string $role = 'ROLE_SUPER_ADMIN',
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function addMenuItems(ConfigureMenuEvent $event): void
    {
        if (!$this->security->isGranted($this->role)) {
            return;
        }

        $menu = $event->getMenu();
        ($menu->getChild('hg_settings.group') ?? $menu)
            ->addChild('hg_utils.system_info.title', ['route' => 'hgabka_utils_admin_system_info', 'label' => 'hg_utils.system_info.title'])
            ->setExtra('icon', '<i class="fa fa-heartbeat"></i>')
            ->setExtra('translation_domain', 'messages');
    }
}
