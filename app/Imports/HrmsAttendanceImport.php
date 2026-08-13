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

    /** @var list<string> */
    public const REQUIRED_HEADERS = ['Name', 'Date'];

    /** @var list<string> */
    public const OPTIONAL_HEADERS = ['Title', 'Wing', 'In', 'Out', 'Status'];

    /** @var list<string> */
    public const ALL_HEADERS = ['Name', 'Title', 'Wing', 'Date', 'In', 'Out', 'Status'];

    public function __construct(
        private readonly HrmsAttendanceImportResult $result,
        private readonly ?int $markedByLoginId,
    ) {}

    public function importFromFile(string $path, string $extension): void
    {
        $headerKeys = null;
        $chunk = [];
        $service = app(HrmsAttendanceService::class);

        foreach (HrmsStreamingSpreadsheetReader::rows($path, $extension) as $cells) {
            if ($this->stopped) {
                break;
            }

            if ($headerKeys === null) {
                $headerKeys = $this->normalizeHeaderKeys($cells);
                $headerError = $this->validateHeaderKeys($headerKeys);
                if ($headerError !== null) {
                    $this->result->errors[] = $headerError;
                    $this->stopped = true;

                    return;
                }

                continue;
            }

            $this->seenRows++;
            $rowNumber = $this->seenRows + 1;

            if ($this->seenRows > self::MAX_ROWS) {
                $this->result->errors[] = __('Maximum :max data rows allowed per import. Split the sheet into smaller files and import again.', ['max' => self::MAX_ROWS]);
                $this->stopped = true;
                break;
            }

            try {
                $payload = $this->rowToPayload($this->assocRow($headerKeys, $cells));
                if ($payload !== null) {
                    $chunk[] = $payload;
                }
            } catch (\Throwable $e) {
                $this->result->errors[] = __('Row :row: :error', [
                    'row' => $rowNumber,
                    'error' => $e->getMessage(),
                ]);
            }

            if (count($chunk) >= self::CHUNK_SIZE) {
                $service->importSheetRows($chunk, $this->markedByLoginId);
                $this->result->imported += count($chunk);
                $chunk = [];
                gc_collect_cycles();
            }
        }

        if ($chunk !== []) {
            $service->importSheetRows($chunk, $this->markedByLoginId);
            $this->result->imported += count($chunk);
            $chunk = [];
        }

        if ($this->result->imported === 0 && $this->result->errors === []) {
            $this->result->errors[] = __('The spreadsheet has no data rows. Download the sample template and add at least one attendance row.');
        }
    }

    /**
     * @param  list<mixed>  $cells
     * @return list<string>
     */
    private function normalizeHeaderKeys(array $cells): array
    {
        $keys = [];
        foreach ($cells as $cell) {
            $keys[] = strtolower(trim(str_replace([' ', '-'], '_', (string) $cell)));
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
            return __('Could not read column headers. Save the file as CSV or Excel (.xlsx) using the sample template headers.');
        }

        $hasName = (bool) array_intersect($keys, ['name', 'employee_name']);
        $hasDate = (bool) array_intersect($keys, ['date', 'attendance_date']);

        if (! $hasName || ! $hasDate) {
            $missing = [];
            if (! $hasName) {
                $missing[] = 'Name';
            }
            if (! $hasDate) {
                $missing[] = 'Date';
            }

            return __('Unsupported or incorrect CSV/Excel format. Missing required column(s): :cols. Download the sample template and use headers: :headers.', [
                'cols' => implode(', ', $missing),
                'headers' => implode(', ', self::ALL_HEADERS),
            ]);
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
        $dateRaw = $this->rawCell($row, ['date', 'attendance_date', 'attendance date']);

        if ($name === '' && ($dateRaw === null || $dateRaw === '')) {
            return null;
        }

        if ($name === '') {
            throw new InvalidArgumentException(__('Name is required.'));
        }

        if ($dateRaw === null || $dateRaw === '') {
            throw new InvalidArgumentException(__('Date is required.'));
        }

        $statusRaw = $this->stringCell($row, ['status']);
        $status = HrmsAttendanceStatuses::normalize($statusRaw);
        if ($statusRaw !== '' && ! HrmsAttendanceStatuses::isKnown($status)) {
            throw new InvalidArgumentException(
                __('Status must be one of: :statuses.', [
                    'statuses' => implode(', ', HrmsAttendanceStatuses::names()),
                ])
            );
        }

        return [
            'employeeName' => $name,
            'employeeTitle' => $this->nullableStringCell($row, ['title', 'employee_title', 'employee title']),
            'wing' => $this->nullableStringCell($row, ['wing']),
            'attendanceDate' => $this->parseSpreadsheetDate($dateRaw),
            'checkInTime' => $this->parseSpreadsheetTime($this->rawCell($row, ['in', 'check_in_time', 'checkin', 'check in'])),
            'checkOutTime' => $this->parseSpreadsheetTime($this->rawCell($row, ['out', 'check_out_time', 'checkout', 'check out'])),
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

    private function nullableStringCell(Collection $row, array $keys): ?string
    {
        $value = $this->stringCell($row, $keys);

        return $value !== '' ? $value : null;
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
