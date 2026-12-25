<?php

namespace Hgabka\UtilsBundle\SystemCheck;

final readonly class DiskSpaceCheck implements HealthCheckInterface
{
    private const int GIGABYTE = 1024 ** 3;

    public function __construct(private string $directory, private int $warningPercent = 10)
    {
    }

    public function check(): CheckResult
    {
        $free = disk_free_space($this->directory);
        $total = disk_total_space($this->directory);
        if (false === $free || false === $total || $total <= 0) {
            return new CheckResult('hg_utils.system_info.disk', CheckStatus::Warning, '?');
        }

        $percent = $free / $total * 100;
        // under one percent nothing can be written reliably any more
        $status = match (true) {
            $percent < 1 => CheckStatus::Error,
            $percent < $this->warningPercent => CheckStatus::Warning,
            default => CheckStatus::Ok,
        };

        return new CheckResult(
            'hg_utils.system_info.disk',
            $status,
            sprintf('%.1f GB / %.1f GB (%d%%)', $free / self::GIGABYTE, $total / self::GIGABYTE, (int) $percent),
            CheckStatus::Ok === $status ? null : 'hg_utils.system_info.disk_low',
        );
    }
}
