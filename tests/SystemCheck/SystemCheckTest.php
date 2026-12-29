<?php

namespace Hgabka\UtilsBundle\Tests\SystemCheck;

use Hgabka\UtilsBundle\DependencyInjection\SystemInfoRegistrar;
use Hgabka\UtilsBundle\SystemCheck\CheckResult;
use Hgabka\UtilsBundle\SystemCheck\CheckStatus;
use Hgabka\UtilsBundle\SystemCheck\EnvironmentCheck;
use Hgabka\UtilsBundle\SystemCheck\HealthCheckInterface;
use Hgabka\UtilsBundle\SystemCheck\MigrationCheck;
use Hgabka\UtilsBundle\SystemCheck\SystemCheckInterface;
use Hgabka\UtilsBundle\SystemCheck\SystemCheckRunner;
use Hgabka\UtilsBundle\SystemCheck\WritableCheck;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @coversNothing
 */
class SystemCheckTest extends TestCase
{
    public function testABrokenCheckIsAnErrorLineAndNotHealthy(): void
    {
        $broken = new class implements HealthCheckInterface {
            public function check(): CheckResult
            {
                throw new RuntimeException('no connection');
            }
        };
        $runner = new SystemCheckRunner([$broken]);

        $this->assertSame(CheckStatus::Error, $runner->run()[0]->status);
        $this->assertSame('no connection', $runner->run()[0]->message);
        $this->assertFalse($runner->isHealthy());
    }

    public function testOnlyTheHealthChecksDecideTheHealth(): void
    {
        $informative = new class implements SystemCheckInterface {
            public function check(): CheckResult
            {
                return new CheckResult('x', CheckStatus::Error);
            }
        };

        $this->assertTrue(new SystemCheckRunner([$informative, new WritableCheck([sys_get_temp_dir()])])->isHealthy());
        $this->assertFalse(new SystemCheckRunner([new WritableCheck(['/no/such/directory'])])->isHealthy());
    }

    public function testDebugInProductionIsAnError(): void
    {
        $this->assertSame(CheckStatus::Error, new EnvironmentCheck('prod', true)->check()->status);
        $this->assertSame(CheckStatus::Ok, new EnvironmentCheck('dev', true)->check()->status);
    }

    public function testTheMigrationCheckNeedsTheMigrationsBundle(): void
    {
        $without = new ContainerBuilder();
        SystemInfoRegistrar::register($without, 10);
        $with = new ContainerBuilder();
        $with->setParameter('kernel.bundles', ['DoctrineMigrationsBundle' => 'x']);
        SystemInfoRegistrar::register($with, 10);

        $this->assertFalse($without->hasDefinition(MigrationCheck::class));
        $this->assertTrue($with->hasDefinition(MigrationCheck::class));
    }
}
