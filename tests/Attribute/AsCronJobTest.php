<?php

namespace Hgabka\UtilsBundle\Tests\Attribute;

use Hgabka\UtilsBundle\Attribute\AsCronJob;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @coversNothing
 */
#[AsCronJob(schedule: '0 * * * *', description: 'Every hour')]
#[AsCronJob(schedule: '@weekly', options: '--external', name: 'slow', timeout: 7200, enabled: false, requires: 'Some\Client', manual: false)]
class AsCronJobTest extends TestCase
{
    public function testAClassCanHaveMoreJobsAndTheyAreReadWithReflection(): void
    {
        $jobs = array_map(
            static fn ($attribute): AsCronJob => $attribute->newInstance(),
            new ReflectionClass(self::class)->getAttributes(AsCronJob::class)
        );

        $this->assertCount(2, $jobs);
        $this->assertSame(['0 * * * *', '', null, 3600, true, null, 'Every hour'], [$jobs[0]->schedule, $jobs[0]->options, $jobs[0]->name, $jobs[0]->timeout, $jobs[0]->enabled, $jobs[0]->requires, $jobs[0]->description]);
        $this->assertSame(['@weekly', '--external', 'slow', 7200, false, 'Some\Client'], [$jobs[1]->schedule, $jobs[1]->options, $jobs[1]->name, $jobs[1]->timeout, $jobs[1]->enabled, $jobs[1]->requires]);
        $this->assertTrue($jobs[0]->manual, 'a job may be run by hand unless it says otherwise');
        $this->assertFalse($jobs[1]->manual);
    }

    public function testAnEmptyScheduleIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AsCronJob('  ');
    }

    public function testTheTimeoutIsPositive(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AsCronJob('* * * * *', timeout: 0);
    }
}
