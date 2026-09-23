<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class HrmsAttendanceQueue
{
    /**
     * Detach a one-shot worker so local `php artisan serve` does not need a second terminal.
     */
    public static function ensureWorker(): void
    {
        if (! Cache::add('hrms-attendance-import-worker', 1, now()->addSeconds(20))) {
            return;
        }

        $php = self::phpCliBinary();
        $artisan = base_path('artisan');
        $log = storage_path('logs/hrms-queue-worker.log');
        $parameters = 'queue:work hrms-imports --queue=hrms-imports --stop-when-empty --tries=3 --timeout=3600 --sleep=1 --memory=512';

        if (PHP_OS_FAMILY === 'Windows') {
            // start /B returns immediately. proc_close() on a piped worker would block the
            // Livewire request until the import finished, so the page stayed on "loading".
            $command = 'start /B "" '.escapeshellarg($php)
                .' -d max_execution_time=0 -d memory_limit=512M '
                .escapeshellarg($artisan).' '.$parameters
                .' >> '.escapeshellarg($log).' 2>&1';
            $handle = @popen($command, 'r');
            if (is_resource($handle)) {
                pclose($handle);
            }

            return;
        }

        $cmd = escapeshellarg($php)
            .' -d max_execution_time=0 -d memory_limit=512M '
            .escapeshellarg($artisan).' '.$parameters
            .' >> '.escapeshellarg($log).' 2>&1 &';
        @exec($cmd);
    }

    /**
     * Prefer a CLI binary. Apache/CGI `php-cgi.exe` cannot run `artisan queue:work`.
     */
    public static function phpCliBinary(): string
    {
        $binary = PHP_BINARY;
        $lower = strtolower($binary);
        if (
            ! str_contains($lower, 'cgi')
            && ! str_contains($lower, 'fpm')
            && ! str_contains($lower, 'php-win')
        ) {
            return $binary;
        }

        $dir = dirname($binary);
        foreach (['php.exe', 'php'] as $name) {
            $candidate = $dir.DIRECTORY_SEPARATOR.$name;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return $binary;
    }
}
