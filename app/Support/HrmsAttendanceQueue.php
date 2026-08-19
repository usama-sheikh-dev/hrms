<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsAttendanceQueue
{
    /**
     * Detach a one-shot worker so local `php artisan serve` does not need a second terminal.
     */
    public static function ensureWorker(): void
    {
        $php = PHP_BINARY;
        $artisan = base_path('artisan');
        $phpFlags = '-d max_execution_time=0 -d memory_limit=512M';
        $parameters = 'queue:work hrms-imports --queue=hrms-imports --stop-when-empty --tries=3 --timeout=0 --sleep=0 --memory=512';

        if (PHP_OS_FAMILY === 'Windows') {
            $cmd = 'cmd /c start /B "" '.escapeshellarg($php).' '.$phpFlags.' '.escapeshellarg($artisan).' '.$parameters;
            pclose(@popen($cmd, 'r'));

            return;
        }

        $cmd = escapeshellarg($php).' '.$phpFlags.' '.escapeshellarg($artisan).' '.$parameters.' > /dev/null 2>&1 &';
        @exec($cmd);
    }
}
