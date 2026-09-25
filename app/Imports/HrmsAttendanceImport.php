<?php

declare(strict_types=1);

namespace App\Imports;

use App\Services\Hrms\HrmsAttendanceService;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsStreamingSpreadsheetReader;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

final class HrmsAttendanceImport
{
    private const MAX_ROWS = 50000;

    private const CHUNK_SIZE = 250;

    private int $seenRows = 0;

    private bool $stopped = false;

    private bool $hasIncompleteRows = false;

    /** @var list<string> */
    public const REQUIRED_HEADERS = ['Name', 'Title', 'Wing', 'Date', 'Status'];

    /** @var list<string> */
    public const OPTIONAL_HEADERS = ['In', 'Out'];

    /** @var list<string> */
    public const ALL_HEADERS = ['Name', 'Title', 'Wing', 'Date', 'In', 'Out', 'Status'];

    public function __construct(
        private readonly HrmsAttendanceImportResult $result,
        private readonly ?int $markedByLoginId,
    ) {}

    public function importFromFile(string $path, string $extension): void
    {
        $payloads = $this->collectPayloads($path, $extension);

        if ($this->result->errors !== []) {
            return;
        }

        if ($payloads === []) {
            $this->setSingleError(
                'empty',
                __('The spreadsheet has no data rows. Download the sample template and add at least one attendance row.')
            );

            return;
        }

        $service = app(HrmsAttendanceService::class);
        foreach (array_chunk($payloads, self::CHUNK_SIZE) as $chunk) {
            $service->importSheetRows($chunk, $this->markedByLoginId);
            $this->result->imported += count($chunk);
            gc_collect_cycles();
        }
    }

    /**
     * Check headers and every data row without writing attendance records.
     */
    public function validateFromFile(string $path, string $extension): void
    {
        $payloads = $this->collectPayloads($path, $extension);

        if ($this->result->errors !== []) {
            return;
        }

        if ($payloads === []) {
            $this->setSingleError(
                'empty',
                __('The spreadsheet has no data rows. Download the sample template and add at least one attendance row.')
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function collectPayloads(string $path, string $extension): array
    {
        $headerKeys = null;
        $payloads = [];
        $this->seenRows = 0;
        $this->stopped = false;
        $this->hasIncompleteRows = false;

        foreach (HrmsStreamingSpreadsheetReader::rows($path, $extension) as $cells) {
            if ($this->stopped) {
                break;
            }

            if ($headerKeys === null) {
                $headerKeys = $this->normalizeHeaderKeys($cells);
                $headerError = $this->validateHeaderKeys($headerKeys);
                if ($headerError !== null) {
                    $this->setSingleError('format', $headerError);

                    return [];
                }

                continue;
            }

            $this->seenRows++;

            if ($this->seenRows > self::MAX_ROWS) {
                $this->setSingleError(
                    'invalid',
                    __('Maximum :max data rows allowed per import. Split the sheet into smaller files and import again.', ['max' => self::MAX_ROWS])
                );

                return [];
            }

            try {
                $payload = $this->rowToPayload($this->assocRow($headerKeys, $cells));
                if ($payload !== null) {
                    $payloads[] = $payload;
                }
            } catch (InvalidArgumentException $e) {
                if ($e->getMessage() === 'incomplete') {
                    $this->hasIncompleteRows = true;
                    $this->stopped = true;
                    break;
                }

                if ($e->getMessage() === 'future_date') {
                    $this->setSingleError(
                        'future_date',
                        __('Attendance cannot be recorded for a future date. Please use today\'s date or an earlier date and try again.')
                    );

                    return [];
                }

                $this->setSingleError(
                    'invalid',
                    __('The file contains invalid Date or Status values. Use DD/MM/YYYY and a valid Status from the sample template.')
                );

                return [];
            } catch (\Throwable $e) {
                $this->setSingleError(
                    'invalid',
                    __('The file could not be read. Download the sample template and try again.')
                );

                return [];
            }
        }

        if ($this->hasIncompleteRows) {
            $this->setSingleError(
                'incomplete',
                __('Unable to import attendance. Please ensure all required fields are complete and try again.')
            );

            return [];
        }

        if ($this->result->errors !== []) {
            return [];
        }

        return $payloads;
    }

    private function setSingleError(string $kind, string $message): void
    {
        $this->result->errorKind = $kind;
        $this->result->errors = [$message];
        $this->stopped = true;
    }

    /**
     * @param  list<mixed>  $cells
     * @return list<string>
     */
    private function normalizeHeaderKeys(array $cells): array
    {
        $keys = [];
        foreach ($cells as $index => $cell) {
            $key = trim((string) $cell);
            if ($index === 0) {
                $key = preg_replace('/^\x{FEFF}/u', '', $key) ?? $key;
                $key = preg_replace('/^\xEF\xBB\xBF/', '', $key) ?? $key;
            }
            $keys[] = strtolower(trim(str_replace([' ', '-'], '_', $key)));
        }

        return $keys;
    }

    /**
     * @param  list<string>  $keys
     */
    private function validateHeaderKeys(array $keys): ?string
    {
        $keys = array_values(array_filter($keys, fn (string $key): bool => $key !== ''));

        if ($keys === []) {
            return __('Unable to import attendance. Please ensure the file contains all required headers with the correct names and try again.');
        }

        $required = [
            'Name' => ['name', 'employee_name'],
            'Title' => ['title', 'employee_title'],
            'Wing' => ['wing'],
            'Date' => ['date', 'attendance_date'],
            'Status' => ['status'],
        ];

        $missing = [];
        foreach ($required as $label => $aliases) {
            if (! array_intersect($keys, $aliases)) {
                $missing[] = $label;
            }
        }

        if ($missing !== []) {
            return __('Unable to import attendance. Please ensure the file contains all required headers with the correct names and try again.');
        }

        return null;
    }

    /**
     * @param  list<string>  $headerKeys
     * @param  list<mixed>  $cells
     */
    private function assocRow(array $headerKeys, array $cells): Collection
    {
        $assoc = [];
        foreach ($headerKeys as $i => $key) {
            if ($key === '') {
                continue;
            }
            $assoc[$key] = $cells[$i] ?? null;
        }

        return collect($assoc);
    }

    /**
     * @return array<string, mixed>|null null = skip empty row
     */
    private function rowToPayload(Collection $row): ?array
    {
        $name = $this->stringCell($row, ['name', 'employee_name', 'employee name']);
        $title = $this->stringCell($row, ['title', 'employee_title', 'employee title']);
        $wing = $this->stringCell($row, ['wing']);
        $dateRaw = $this->rawCell($row, ['date', 'attendance_date', 'attendance date']);
        $statusRaw = $this->stringCell($row, ['status']);

        $inRaw = $this->rawCell($row, ['in', 'check_in_time', 'checkin', 'check in']);
        $outRaw = $this->rawCell($row, ['out', 'check_out_time', 'checkout', 'check out']);

        $rowIsEmpty = $name === ''
            && $title === ''
            && $wing === ''
            && ($dateRaw === null || $dateRaw === '')
            && $statusRaw === ''
            && ($inRaw === null || $inRaw === '')
            && ($outRaw === null || $outRaw === '');

        if ($rowIsEmpty) {
            return null;
        }

        $missing = [];
        if ($name === '') {
            $missing[] = 'Name';
        }
        if ($title === '') {
            $missing[] = 'Title';
        }
        if ($wing === '') {
            $missing[] = 'Wing';
        }
        if ($dateRaw === null || trim((string) $dateRaw) === '') {
            $missing[] = 'Date';
        }
        if ($statusRaw === '') {
            $missing[] = 'Status';
        }

        if ($missing !== []) {
            throw new InvalidArgumentException('incomplete');
        }

        $status = HrmsAttendanceStatuses::normalize($statusRaw);
        if (! HrmsAttendanceStatuses::isKnown($status)) {
            throw new InvalidArgumentException(
                __('Status must be one of: :statuses.', [
                    'statuses' => implode(', ', HrmsAttendanceStatuses::names()),
                ])
            );
        }

        $attendanceDate = $this->parseSpreadsheetDate($dateRaw);
        if ($attendanceDate > now()->format('Y-m-d')) {
            throw new InvalidArgumentException('future_date');
        }

        return [
            'employeeName' => $name,
            'employeeTitle' => $title,
            'wing' => $wing,
            'attendanceDate' => $attendanceDate,
            'checkInTime' => $this->parseSpreadsheetTime($inRaw),
            'checkOutTime' => $this->parseSpreadsheetTime($outRaw),
            'status' => $status,
        ];
    }

    private function rawCell(Collection $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (! $row->has($key)) {
                continue;
            }
            $v = $row->get($key);
            if ($v !== null && $v !== '') {
                return $v;
            }
        }

        return null;
    }

    private function stringCell(Collection $row, array $keys): string
    {
        $v = $this->rawCell($row, $keys);

        return $v === null ? '' : trim((string) $v);
    }

    private function parseSpreadsheetDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            throw new InvalidArgumentException(__('Date is empty.'));
        }

        if (is_numeric($value)) {
            $n = (float) $value;
            if ($n >= 1 && $n < 1000000) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($n))->format('Y-m-d');
            }
        }

        $s = trim((string) $value);

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $s)) {
            return Carbon::createFromFormat('d/m/Y', $s)->format('Y-m-d');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return $s;
        }

        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            throw new InvalidArgumentException(
                __('Date ":value" is invalid. Use DD/MM/YYYY (example: 06/08/2026).', ['value' => $s])
            );
        }
    }

    private function parseSpreadsheetTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $n = (float) $value;
            if ($n >= 0 && $n < 1) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($n))->format('H:i:s');
            }
        }

        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }

        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $s)) {
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $s)) {
                return $s;
            }
            if (preg_match('/^\d{2}:\d{2}$/', $s)) {
                return $s.':00';
            }
            $parts = explode(':', $s, 3);

            return str_pad($parts[0], 2, '0', STR_PAD_LEFT).':'.$parts[1].':00';
        }

        try {
            return Carbon::parse($s)->format('H:i:s');
        } catch (\Throwable) {
            throw new InvalidArgumentException(
                __('Time ":value" is invalid. Use HH:MM or a 12-hour time (example: 09:00 AM).', ['value' => $s])
            );
        }
    }
}
