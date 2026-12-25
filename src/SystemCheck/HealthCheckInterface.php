<?php

namespace Hgabka\UtilsBundle\SystemCheck;

/**
 * A check without which the site does not work: the health endpoint runs these too.
 */
interface HealthCheckInterface extends SystemCheckInterface
{
}
