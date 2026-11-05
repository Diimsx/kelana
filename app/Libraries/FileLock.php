<?php

namespace App\Libraries;

class FileLock
{
    protected string $lockDir;
    /**
     * @var array<string, resource>
     */
    protected array $handles = [];

    public function __construct(?string $lockDir = null)
    {
        $this->lockDir = $lockDir ?? (defined('WRITEPATH') ? WRITEPATH . 'locks/' : sys_get_temp_dir() . '/kelana_locks/');
        if (! is_dir($this->lockDir)) {
            @mkdir($this->lockDir, 0777, true);
        }
    }

    /**
     * Acquire an atomic non-blocking lock.
     *
     * @param string $key
     * @return bool
     */
    public function acquire(string $key): bool
    {
        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        $filePath = $this->lockDir . $safeKey . '.lock';

        $fp = @fopen($filePath, 'c+');
        if (! $fp) {
            return false;
        }

        if (flock($fp, LOCK_EX | LOCK_NB)) {
            $this->handles[$key] = $fp;
            fwrite($fp, (string) time());
            return true;
        }

        fclose($fp);
        return false;
    }

    /**
     * Release lock.
     *
     * @param string $key
     * @return void
     */
    public function release(string $key): void
    {
        if (isset($this->handles[$key])) {
            flock($this->handles[$key], LOCK_UN);
            fclose($this->handles[$key]);
            unset($this->handles[$key]);

            $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
            $filePath = $this->lockDir . $safeKey . '.lock';
            @unlink($filePath);
        }
    }

    public function __destruct()
    {
        foreach (array_keys($this->handles) as $key) {
            $this->release($key);
        }
    }
}
