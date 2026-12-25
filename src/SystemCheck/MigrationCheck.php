<?php

namespace Hgabka\UtilsBundle\SystemCheck;

use Doctrine\Migrations\DependencyFactory;

final readonly class MigrationCheck implements SystemCheckInterface
{
    public function __construct(private DependencyFactory $dependencyFactory)
    {
    }

    public function check(): CheckResult
    {
        $new = count($this->dependencyFactory->getMigrationStatusCalculator()->getNewMigrations());

        return new CheckResult(
            'hg_utils.system_info.migrations',
            0 === $new ? CheckStatus::Ok : CheckStatus::Warning,
            (string) $new,
            0 === $new ? null : 'hg_utils.system_info.migrations_pending',
        );
    }
}
