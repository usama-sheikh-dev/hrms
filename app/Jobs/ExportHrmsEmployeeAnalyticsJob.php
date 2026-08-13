<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Hrms\HrmsEmployeeAnalyticsExportService;
use App\Support\HrmsEmployeeAnalyticsExportStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ExportHrmsEmployeeAnalyticsJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 2;

    public int $timeout = 3600;

    public int $backoff = 15;

    /**
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $selectedColumns
     */
    public function __construct(
        public int $userId,
        public string $format,
        public array $filters,
        public array $selectedColumns,
        public string $storedPath,
        public string $downloadName,
    ) {
        $this->onConnection('hrms-imports');
        $this->onQueue('hrms-imports');
    }

    public function handle(HrmsEmployeeAnalyticsExportService $exporter): void
    {
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        HrmsEmployeeAnalyticsExportStatus::put($this->userId, [
            'status' => HrmsEmployeeAnalyticsExportStatus::RUNNING,
            'message' => __('Employee report export is running.'),
            'filename' => $this->downloadName,
            'path' => $this->storedPath,
            'format' => $this->format,
        ]);

        $absolutePath = Storage::disk('local')->path($this->storedPath);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            $rows = $exporter->write(
                $this->format,
                $absolutePath,
                $this->filters,
                $this->selectedColumns,
                $this->userId,
            );
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete($this->storedPath);
            throw $e;
        }

        HrmsEmployeeAnalyticsExportStatus::put($this->userId, [
            'status' => HrmsEmployeeAnalyticsExportStatus::DONE,
            'message' => $rows === 0
                ? __('No employees matched the current filters.')
                : __('Employee report is ready. :count record(s) included.', ['count' => $rows]),
            'filename' => $this->downloadName,
            'path' => $this->storedPath,
            'format' => $this->format,
            'rows' => $rows,
        ]);
    }

    public function failed(?Throwable $e): void
    {
        Storage::disk('local')->delete($this->storedPath);
        HrmsEmployeeAnalyticsExportStatus::put($this->userId, [
            'status' => HrmsEmployeeAnalyticsExportStatus::FAILED,
            'message' => $e ? $this->friendlyMessage($e) : __('Employee report export failed. Please try again.'),
            'filename' => $this->downloadName,
            'path' => '',
            'format' => $this->format,
        ]);
    }

    private function friendlyMessage(Throwable $e): string
    {
        if ($e instanceof MaxAttemptsExceededException) {
            return __('Employee report export timed out. Please try again with fewer columns.');
        }

        $message = trim($e->getMessage());
        if ($message !== '' && strlen($message) < 180) {
            return __('Export failed: :message', ['message' => $message]);
        }

        return __('Employee report export failed. Please try again.');
    }
}
