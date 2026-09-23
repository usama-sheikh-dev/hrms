<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Imports\HrmsAttendanceImport;
use App\Imports\HrmsAttendanceImportResult;
use Illuminate\Queue\MaxAttemptsExceededException;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class HrmsAttendanceImportRunner
{
    /**
     * @return array{ok: bool, imported: int, message: string, errors: list<string>}
     */
    public function run(string $storedPath, string $extension, ?int $markedByLoginId): array
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(600);

        $absolutePath = Storage::disk('local')->path($storedPath);
        $result = new HrmsAttendanceImportResult;

        if (! is_readable($absolutePath)) {
            Storage::disk('local')->delete($storedPath);

            return [
                'ok' => false,
                'imported' => 0,
                'message' => __('The uploaded file could not be read. Please try again.'),
                'errors' => [],
            ];
        }

        try {
            (new HrmsAttendanceImport($result, $markedByLoginId))
                ->importFromFile($absolutePath, $extension);
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete($storedPath);

            return [
                'ok' => false,
                'imported' => 0,
                'message' => $this->friendlyMessage($e),
                'errors' => [],
            ];
        }

        Storage::disk('local')->delete($storedPath);

        if ($result->errors !== []) {
            return [
                'ok' => false,
                'imported' => 0,
                'message' => $result->errors[0]
                    ?? __('Import failed. Download the sample template and try again.'),
                'errors' => $result->errors,
            ];
        }

        return [
            'ok' => true,
            'imported' => $result->imported,
            'message' => __('Attendance imported successfully.'),
            'errors' => [],
        ];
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
