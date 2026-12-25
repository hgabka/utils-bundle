<?php

namespace Hgabka\UtilsBundle\SystemCheck;

use Throwable;

readonly class SystemCheckRunner
{
    /**
     * @param iterable<SystemCheckInterface> $checks
     */
    public function __construct(private iterable $checks)
    {
    }

    /**
     * @return list<CheckResult>
     */
    public function run(): array
    {
        $results = [];
        foreach ($this->checks as $check) {
            $results[] = $this->result($check);
        }

        return $results;
    }

    public function isHealthy(): bool
    {
        foreach ($this->checks as $check) {
            if ($check instanceof HealthCheckInterface && CheckStatus::Error === $this->result($check)->status) {
                return false;
            }
        }

        return true;
    }

    private function result(SystemCheckInterface $check): CheckResult
    {
        // a broken check is a finding, not a broken page
        try {
            return $check->check();
        } catch (Throwable $e) {
            return new CheckResult($check::class, CheckStatus::Error, '', $e->getMessage());
        }
    }
}
