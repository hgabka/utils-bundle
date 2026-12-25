<?php

namespace Hgabka\UtilsBundle\SystemCheck;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

final readonly class DatabaseCheck implements HealthCheckInterface
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @throws Exception without a connection
     */
    public function check(): CheckResult
    {
        return new CheckResult('hg_utils.system_info.database', CheckStatus::Ok, $this->connection->getServerVersion());
    }
}
