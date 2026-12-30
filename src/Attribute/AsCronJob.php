<?php

namespace Hgabka\UtilsBundle\Attribute;

use Attribute;
use InvalidArgumentException;

/**
 * Says a console command is a job that is to be run now and then: when, and with what.
 *
 * It is only a mark: the commands carry it (the bundles with their own defaults, a project with its own), and the
 * hgabka/cron-bundle runs them, if it is installed; without it the mark does nothing. A command can have more of them
 * (the same command with other options, e.g. a slow check once a week).
 *
 *     #[AsCommand(name: 'hgabka:nodes:cron')]
 *     #[AsCronJob(schedule: '0 * * * *')]
 *     class CronUpdateNodeCommand extends Command
 *
 * The project can change the schedule of a job, or turn it off, in the configuration of the cron bundle.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class AsCronJob
{
    /**
     * @param string      $schedule    a crontab expression ("0 * * * *") or one of its shortcuts ("@hourly", "@daily")
     * @param string      $options     added to the command line, e.g. "--external"
     * @param null|string $name        the name of the job; by default the command and its options. Give one when two jobs of the same command
     *                                 would have the same
     * @param int         $timeout     seconds, then the job is stopped
     * @param bool        $enabled     whether the job runs unless the project says otherwise: a job that the projects differ in is off by default
     * @param null|string $requires    a class the job needs (e.g. an HTTP client); without it the job is not available
     * @param null|string $description what the job is for, for the admin: a translation key of the "messages" domain (translated there), or a plain text
     * @param bool        $manual      whether it may be run by hand ("run now" in the admin): a job that must not run out of its time (a monthly
     *                                 invoicing) says false. The project can change it in the configuration of the cron bundle
     * @param null|string $title       a short name of the job for people, shown in the admin instead of the command: a translation key of
     *                                 the "messages" domain, or a plain text
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $schedule,
        public string $options = '',
        public ?string $name = null,
        public int $timeout = 3600,
        public bool $enabled = true,
        public ?string $requires = null,
        public ?string $description = null,
        public bool $manual = true,
        public ?string $title = null,
    ) {
        if ('' === trim($schedule)) {
            throw new InvalidArgumentException('A cron job needs a schedule, e.g. "0 * * * *".');
        }

        if ($timeout < 1) {
            throw new InvalidArgumentException('The timeout of a cron job is a positive number of seconds.');
        }
    }
}
