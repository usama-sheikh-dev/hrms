<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsEmployeeProfilePdfService;
use App\Support\HrmsEmployeeProfileExportStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ExportHrmsEmployeeProfileJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 2;

    public int $timeout = 600;

    public int $backoff = 15;

    /**
     * @param  list<string>  $sections
     */
    public function __construct(
        public int $userId,
        public int $employeeId,
        public array $sections,
        public string $storedPath,
        public string $downloadName,
    ) {
        $this->onConnection('hrms-imports');
        $this->onQueue('hrms-imports');
    }

    public function handle(HrmsEmployeeProfilePdfService $exporter): void
    {
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        HrmsEmployeeProfileExportStatus::put($this->userId, [
            'status' => HrmsEmployeeProfileExportStatus::RUNNING,
            'message' => __('Employee profile PDF is being prepared.'),
            'filename' => $this->downloadName,
            'path' => $this->storedPath,
            'employeeId' => $this->employeeId,
        ]);

        $employee = HrmsEmployee::query()->find($this->employeeId);
        if ($employee === null) {
            throw new \RuntimeException(__('Employee not found.'));
        }

        $absolutePath = Storage::disk('local')->path($this->storedPath);
        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        try {
            $exporter->write($absolutePath, $employee, $this->sections);
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete($this->storedPath);
            throw $e;
        }

        HrmsEmployeeProfileExportStatus::put($this->userId, [
            'status' => HrmsEmployeeProfileExportStatus::DONE,
            'message' => __('Employee profile PDF is ready.'),
            'filename' => $this->downloadName,
            'path' => $this->storedPath,
            'employeeId' => $this->employeeId,
        ]);
    }

    public function failed(?Throwable $e): void
    {
        Storage::disk('local')->delete($this->storedPath);
        HrmsEmployeeProfileExportStatus::put($this->userId, [
            'status' => HrmsEmployeeProfileExportStatus::FAILED,
            'message' => $e ? $this->friendlyMessage($e) : __('Employee profile PDF failed. Please try again.'),
            'filename' => $this->downloadName,
            'path' => '',
            'employeeId' => $this->employeeId,
        ]);
    }

    private function friendlyMessage(Throwable $e): string
    {
        if ($e instanceof MaxAttemptsExceededException) {
            return __('Employee profile PDF timed out. Try fewer sections and download again.');
        }

        $raw = trim($e->getMessage());
        $lower = strtolower($raw);

        if (str_contains($lower, 'allowed memory size') || str_contains($lower, 'memory exhausted')) {
            return __('The profile PDF is too large for memory. Select fewer sections and try again.');
        }

        if ($raw !== '' && strlen($raw) < 180) {
            return __('Profile PDF failed: :message', ['message' => $raw]);
        }

        return __('Employee profile PDF failed. Please try again.');
    }
}
