<?php

namespace Hgabka\UtilsBundle\SystemCheck;

final readonly class WritableCheck implements HealthCheckInterface
{
    /**
     * @param list<string> $directories
     */
    public function __construct(private array $directories)
    {
    }

    public function check(): CheckResult
    {
        $locked = array_values(array_filter($this->directories, static fn (string $directory): bool => !is_writable($directory)));

        return new CheckResult(
            'hg_utils.system_info.writable',
            [] === $locked ? CheckStatus::Ok : CheckStatus::Error,
            implode(', ', array_map(basename(...), [] === $locked ? $this->directories : $locked)),
            [] === $locked ? null : 'hg_utils.system_info.not_writable',
        );
    }
}
