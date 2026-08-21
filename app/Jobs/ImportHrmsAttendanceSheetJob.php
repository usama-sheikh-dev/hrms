<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Imports\HrmsAttendanceImport;
use App\Imports\HrmsAttendanceImportResult;
use App\Support\HrmsAttendanceImportStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ImportHrmsAttendanceSheetJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    public int $timeout = 3600;

    public int $backoff = 15;

    public function __construct(
        public string $storedPath,
        public string $extension,
        public ?int $markedByLoginId,
    ) {
        $this->onConnection('hrms-imports');
        $this->onQueue('hrms-imports');
    }

    public function handle(): void
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $userId = (int) ($this->markedByLoginId ?? 0);
        HrmsAttendanceImportStatus::put($userId, [
            'status' => HrmsAttendanceImportStatus::RUNNING,
            'message' => __('Attendance import is running.'),
        ]);

        $absolutePath = Storage::disk('local')->path($this->storedPath);
        $result = new HrmsAttendanceImportResult;

        if (! is_readable($absolutePath)) {
            HrmsAttendanceImportStatus::put($userId, [
                'status' => HrmsAttendanceImportStatus::FAILED,
                'message' => __('The uploaded file could not be read. Please try again.'),
            ]);

            return;
        }

        try {
            (new HrmsAttendanceImport($result, $this->markedByLoginId))
                ->importFromFile($absolutePath, $this->extension);
        } catch (Throwable $e) {
            report($e);
            throw $e;
        }

        if ($result->imported === 0) {
            $shown = array_slice($result->errors, 0, 3);
            HrmsAttendanceImportStatus::put($userId, [
                'status' => HrmsAttendanceImportStatus::FAILED,
                'imported' => 0,
                'errors' => $result->errors,
                'message' => $shown !== []
                    ? __('Import failed. :issues', ['issues' => implode(' ', $shown)])
                    : __('No rows were imported. Download the sample template and check Name and Date columns.'),
            ]);
            Storage::disk('local')->delete($this->storedPath);

            return;
        }

        HrmsAttendanceImportStatus::put($userId, [
            'status' => HrmsAttendanceImportStatus::DONE,
            'imported' => $result->imported,
            'errors' => $result->errors,
            'message' => $result->errors === []
                ? __('Attendance imported successfully.')
                : __('Attendance imported successfully. :count row(s) saved with some issues.', ['count' => $result->imported]),
        ]);
        Storage::disk('local')->delete($this->storedPath);
    }

    public function failed(?Throwable $e): void
    {
        $userId = (int) ($this->markedByLoginId ?? 0);
        HrmsAttendanceImportStatus::put($userId, [
            'status' => HrmsAttendanceImportStatus::FAILED,
            'message' => $e ? $this->friendlyMessage($e) : __('Import failed. Please download the sample template and try again.'),
        ]);
        Storage::disk('local')->delete($this->storedPath);
    }

    private function friendlyMessage(Throwable $e): string
    {
        $raw = trim($e->getMessage());
        $lower = strtolower($raw);

        if (
            $e instanceof MaxAttemptsExceededException
            || str_contains($lower, 'attempted too many times')
        ) {
            return __('The import was interrupted before it finished. Please try again.');
        }

        if (
            str_contains($lower, 'identify a reader')
            || str_contains($lower, 'unsupported file')
            || str_contains($lower, 'could not open')
            || str_contains($lower, 'is not readable')
            || str_contains($lower, 'encoding')
        ) {
            return __('Unsupported or unreadable file. Please upload a valid .xlsx, .xls, or .csv file that matches the sample template.');
        }

        if (str_contains($lower, 'allowed memory size') || str_contains($lower, 'memory exhausted')) {
            return __('The spreadsheet is too large to import in one go. Split it (for example by year or month) and import each file separately.');
        }

        if (str_contains($lower, 'maximum execution time')) {
            return __('The import timed out because the sheet has too many rows. Split the file into smaller sheets and import again.');
        }

        if ($raw === '') {
            return __('Import failed. Please download the sample template and try again.');
        }

        return __('Import failed: :error', ['error' => $raw]);
    }
}
