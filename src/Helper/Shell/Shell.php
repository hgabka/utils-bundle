<?php

namespace Hgabka\UtilsBundle\Helper\Shell;

use function count;

/**
 * A wrapper class which makes it possible to execute shell commands in the background.
 */
readonly class Shell implements ShellInterface
{
    /**
     * @return null|false|string The process id
     */
    public function runInBackground(string $command, int $priority = 0): string|false|null
    {
        if ($priority) {
            $pid = shell_exec("nohup nice -n $priority $command > /dev/null & echo $!");
        } else {
            $pid = shell_exec("nohup $command > /dev/null & echo $!");
        }

        return $pid;
    }

    public function isRunning(int $pid): bool
    {
        exec("ps $pid", $processState);

        return count($processState) >= 2;
    }

    /**
     * BE AWARE: when you use this method, make sure you don't use for example a http parameter as $pid because then you have a security hole !!!
     *
     * @return bool true when the process was successfully killed, false when the process wasn't running
     */
    public function kill(int $pid): bool
    {
        if ($this->isRunning($pid)) {
            exec("kill -KILL $pid");

            return true;
        }

        return false;
    }
}
