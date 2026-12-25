<?php

namespace Hgabka\UtilsBundle\SystemCheck;

/**
 * A line of the system information page. A service implementing it is on the page (autoconfigure).
 */
interface SystemCheckInterface
{
    public function check(): CheckResult;
}
