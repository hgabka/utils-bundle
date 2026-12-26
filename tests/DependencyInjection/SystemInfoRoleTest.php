<?php

namespace Hgabka\UtilsBundle\Tests\DependencyInjection;

use Hgabka\UtilsBundle\Controller\SystemInfoController;
use Hgabka\UtilsBundle\DependencyInjection\Configuration;
use Hgabka\UtilsBundle\DependencyInjection\SystemInfoRegistrar;
use Hgabka\UtilsBundle\EventListener\SystemInfoMenuListener;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[CoversClass(SystemInfoRegistrar::class)]
#[CoversClass(Configuration::class)]
final class SystemInfoRoleTest extends TestCase
{
    public function testThePageIsForSuperAdminsUnlessAnotherRoleIsSet(): void
    {
        $default = new Processor()->processConfiguration(new Configuration(), []);
        self::assertSame('ROLE_SUPER_ADMIN', $default['system_info']['role']);
        $empty = new Processor()->processConfiguration(new Configuration(), [['system_info' => ['enabled' => true, 'role' => null]]]);
        self::assertSame('ROLE_SUPER_ADMIN', $empty['system_info']['role']);

        $container = new ContainerBuilder();
        SystemInfoRegistrar::register($container, 10, 'ROLE_SYSTEM_INFO');

        foreach ([SystemInfoController::class, SystemInfoMenuListener::class] as $class) {
            self::assertSame('ROLE_SYSTEM_INFO', $container->getDefinition($class)->getArgument('$role'));
        }
    }
}
