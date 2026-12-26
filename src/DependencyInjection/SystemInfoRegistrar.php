<?php

namespace Hgabka\UtilsBundle\DependencyInjection;

use Hgabka\UtilsBundle\Controller\SystemInfoController;
use Hgabka\UtilsBundle\EventListener\SystemInfoMenuListener;
use Hgabka\UtilsBundle\SystemCheck\DatabaseCheck;
use Hgabka\UtilsBundle\SystemCheck\DiskSpaceCheck;
use Hgabka\UtilsBundle\SystemCheck\EnvironmentCheck;
use Hgabka\UtilsBundle\SystemCheck\MigrationCheck;
use Hgabka\UtilsBundle\SystemCheck\PhpCheck;
use Hgabka\UtilsBundle\SystemCheck\SystemCheckInterface;
use Hgabka\UtilsBundle\SystemCheck\SystemCheckRunner;
use Hgabka\UtilsBundle\SystemCheck\WritableCheck;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The services of the system information page and the health endpoint (hgabka_utils.system_info).
 */
final class SystemInfoRegistrar
{
    private const string TAG = 'hgabka_utils.system_check';

    public static function register(ContainerBuilder $container, int $diskWarningPercent, string $role = 'ROLE_SUPER_ADMIN'): void
    {
        $container->registerForAutoconfiguration(SystemCheckInterface::class)->addTag(self::TAG);

        $arguments = [
            PhpCheck::class => [],
            EnvironmentCheck::class => ['%kernel.environment%', '%kernel.debug%'],
            DatabaseCheck::class => [],
            DiskSpaceCheck::class => ['%kernel.project_dir%', $diskWarningPercent],
            WritableCheck::class => [['%kernel.cache_dir%', '%kernel.logs_dir%']],
        ];
        $bundles = $container->hasParameter('kernel.bundles') ? (array) $container->getParameter('kernel.bundles') : [];
        if (isset($bundles['DoctrineMigrationsBundle'])) {
            $arguments[MigrationCheck::class] = [];
        }

        foreach ($arguments as $class => $values) {
            $definition = $container->register($class)->setAutowired(true)->addTag(self::TAG);
            foreach ($values as $index => $value) {
                $definition->setArgument($index, $value);
            }
        }
        if (isset($arguments[MigrationCheck::class])) {
            $container->getDefinition(MigrationCheck::class)->setArgument(0, new Reference('doctrine.migrations.dependency_factory'));
        }

        $container->register(SystemCheckRunner::class)->setArgument(0, new TaggedIteratorArgument(self::TAG));
        $container->register(SystemInfoController::class)->setAutowired(true)->setAutoconfigured(true)->setArgument('$role', $role)->addTag('controller.service_arguments');
        $container->register(SystemInfoMenuListener::class)
            ->setAutowired(true)
            ->setArgument('$role', $role)
            ->addTag('kernel.event_listener', ['event' => 'sonata.admin.event.configure.menu.sidebar', 'method' => 'addMenuItems']);
    }
}
