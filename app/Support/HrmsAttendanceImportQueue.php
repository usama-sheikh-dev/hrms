<?php

declare(strict_types=1);

namespace App\Support;

use App\Jobs\ImportHrmsAttendanceSheetJob;

final class HrmsAttendanceImportQueue
{
    public static function dispatch(ImportHrmsAttendanceSheetJob $job): void
    {
        dispatch($job);
        HrmsAttendanceQueue::ensureWorker();
    }

    public static function ensureWorker(): void
    {
        HrmsAttendanceQueue::ensureWorker();
    }
}
