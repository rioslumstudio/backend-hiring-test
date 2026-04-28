<?php
namespace RioSlum\HiringTest\Services;

class Log
{
    public function __construct(
        private ?string $logFilePath = null
    ) {
    }

    public function info(string $message): void
    {
        $this->writeLog('INFO', $message);
    }

    public function error(string $message): void
    {
        $this->writeLog('ERROR', $message);
    }

    private function writeLog(string $level, string $message): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $msg = "[$timestamp] [$level] $message\n";

        if ($this->logFilePath === null) {
            echo $msg;
            return;
        }
        file_put_contents($this->logFilePath, $msg, FILE_APPEND);
    }
}
?>
