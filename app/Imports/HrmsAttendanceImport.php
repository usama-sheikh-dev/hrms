<?php

declare(strict_types=1);

namespace App\Imports;

use App\Services\Hrms\HrmsAttendanceService;
use App\Support\HrmsAttendanceStatuses;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

final class HrmsAttendanceImport implements ToCollection, WithHeadingRow
{
    private const MAX_ROWS = 5000;

    public function __construct(
        private readonly HrmsAttendanceImportResult $result,
        private readonly ?int $markedByLoginId,
    ) {}

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            $this->result->errors[] = 'The spreadsheet has no data rows.';

            return;
        }

        if ($rows->count() > self::MAX_ROWS) {
            $this->result->errors[] = 'Maximum '.self::MAX_ROWS.' data rows allowed per import.';

            return;
        }

        $service = app(HrmsAttendanceService::class);

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;
            if (! $row instanceof Collection) {
                $row = collect($row);
            }

            try {
                $payload = $this->rowToPayload($row);
                if ($payload === null) {
                    continue;
                }
                $service->importSheetRow($payload, $this->markedByLoginId);
                $this->result->imported++;
            } catch (\Throwable $e) {
                $this->result->errors[] = 'Row '.$rowNumber.': '.$e->getMessage();
            }
        }

        if ($this->result->imported === 0 && $this->result->errors === []) {
            $this->result->errors[] = 'No rows were imported. Add data rows or check that Name and Date are filled.';
        }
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
            throw new InvalidArgumentException('Name is required.');
        }

        if ($dateRaw === null || $dateRaw === '') {
            throw new InvalidArgumentException('Date is required.');
        }

        $statusRaw = $this->stringCell($row, ['status']);
        $status = HrmsAttendanceStatuses::normalize($statusRaw);
        if ($statusRaw !== '' && ! HrmsAttendanceStatuses::isKnown($status)) {
            throw new InvalidArgumentException(
                'Status must be one of: '.implode(', ', HrmsAttendanceStatuses::SHEET_STATUSES).'.'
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
            throw new InvalidArgumentException('Date is empty.');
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

        return Carbon::parse($s)->format('Y-m-d');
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

        return Carbon::parse($s)->format('H:i:s');
    }
}
