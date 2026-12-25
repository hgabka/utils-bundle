<?php

namespace Hgabka\UtilsBundle\SystemCheck;

use Symfony\Component\HttpKernel\Kernel;

final readonly class EnvironmentCheck implements SystemCheckInterface
{
    public function __construct(private string $environment, private bool $debug)
    {
    }

    public function check(): CheckResult
    {
        $debugInProduction = 'prod' === $this->environment && $this->debug;

        return new CheckResult(
            'hg_utils.system_info.symfony',
            $debugInProduction ? CheckStatus::Error : CheckStatus::Ok,
            Kernel::VERSION . ', ' . $this->environment . ($this->debug ? ', debug' : ''),
            $debugInProduction ? 'hg_utils.system_info.debug_in_prod' : null,
        );
    }
}
