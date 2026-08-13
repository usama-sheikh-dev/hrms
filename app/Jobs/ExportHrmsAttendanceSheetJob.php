<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Hrms\HrmsAttendanceExportService;
use App\Support\HrmsAttendanceExportStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ExportHrmsAttendanceSheetJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    public int $timeout = 3600;

    public int $backoff = 15;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public int $userId,
        public array $filters,
        public string $storedPath,
        public string $downloadName,
    ) {
        $this->onConnection('hrms-imports');
        $this->onQueue('hrms-imports');
    }

    public function handle(HrmsAttendanceExportService $exporter): void
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        HrmsAttendanceExportStatus::put($this->userId, [
            'status' => HrmsAttendanceExportStatus::RUNNING,
            'message' => __('Attendance export is running.'),
            'filename' => $this->downloadName,
            'path' => $this->storedPath,
        ]);

        $absolutePath = Storage::disk('local')->path($this->storedPath);

        try {
            $rows = $exporter->writeXlsx($absolutePath, $this->filters);
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete($this->storedPath);
            throw $e;
        }

        HrmsAttendanceExportStatus::put($this->userId, [
            'status' => HrmsAttendanceExportStatus::DONE,
            'message' => $rows === 0
                ? __('No attendance rows matched the current filters.')
                : __('Attendance export is ready. :count row(s) included.', ['count' => $rows]),
            'filename' => $this->downloadName,
            'path' => $this->storedPath,
            'rows' => $rows,
        ]);
    }

    public function failed(?Throwable $e): void
    {
        Storage::disk('local')->delete($this->storedPath);
        HrmsAttendanceExportStatus::put($this->userId, [
            'status' => HrmsAttendanceExportStatus::FAILED,
            'message' => $e ? $this->friendlyMessage($e) : __('Attendance export failed. Please try again.'),
            'filename' => $this->downloadName,
            'path' => '',
        ]);
    }

    private function friendlyMessage(Throwable $e): string
    {
        $raw = trim($e->getMessage());
        $lower = strtolower($raw);

        if (
            $e instanceof MaxAttemptsExceededException
            || str_contains($lower, 'attempted too many times')
        ) {
            return __('The export was interrupted before it finished. Please try again.');
        }

        if (str_contains($lower, 'allowed memory size') || str_contains($lower, 'memory exhausted')) {
            return __('The export is too large for the 128MB memory limit. Narrow the date or status filters and try again.');
        }

        if (str_contains($lower, 'maximum execution time')) {
            return __('The export timed out. Narrow the filters and try again.');
        }

        if ($raw === '') {
            return __('Attendance export failed. Please try again.');
        }

        return __('Attendance export failed: :error', ['error' => $raw]);
    }
}
