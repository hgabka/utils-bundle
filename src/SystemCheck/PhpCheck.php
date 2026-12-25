<?php

namespace Hgabka\UtilsBundle\SystemCheck;

use const FILTER_VALIDATE_BOOL;
use const PHP_VERSION;

final readonly class PhpCheck implements SystemCheckInterface
{
    public function check(): CheckResult
    {
        $opcache = filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOL);

        return new CheckResult(
            'hg_utils.system_info.php',
            $opcache ? CheckStatus::Ok : CheckStatus::Warning,
            PHP_VERSION . ', memory_limit ' . ini_get('memory_limit'),
            $opcache ? null : 'hg_utils.system_info.opcache_off',
        );
    }
}
