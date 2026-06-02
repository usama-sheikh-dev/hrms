<?php

declare(strict_types=1);

namespace App\Imports;

use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsAttendanceService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

final class HrmsAttendanceImport implements ToCollection, WithHeadingRow
{
    private const MAX_ROWS = 2000;

    /** @var list<string> */
    private const STATUSES = ['present', 'absent', 'late', 'half_day', 'on_leave'];

    public function __construct(
        private readonly HrmsAttendanceImportResult $result,
        private readonly int $markedByLoginId,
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
                $service->saveManual($payload, $this->markedByLoginId);
                $this->result->imported++;
            } catch (\Throwable $e) {
                $this->result->errors[] = 'Row '.$rowNumber.': '.$e->getMessage();
            }
        }

        if ($this->result->imported === 0 && $this->result->errors === []) {
            $this->result->errors[] = 'No rows were imported. Add data rows or check that employee_code and attendance_date are filled.';
        }
    }

    /**
     * @return array<string, mixed>|null null = skip empty row
     */
    private function rowToPayload(Collection $row): ?array
    {
        $code = $this->stringCell($row, ['employee_code', 'employeecode', 'code']);
        $dateRaw = $this->rawCell($row, ['attendance_date', 'date', 'attendance date']);

        if ($code === '' && ($dateRaw === null || $dateRaw === '')) {
            return null;
        }

        if ($code === '') {
            throw new InvalidArgumentException('employee_code is required.');
        }

        if ($dateRaw === null || $dateRaw === '') {
            throw new InvalidArgumentException('attendance_date is required.');
        }

        $employee = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->whereRaw('LOWER(TRIM(employeeCode)) = ?', [Str::lower(trim($code))])
            ->first();

        if (! $employee) {
            throw new InvalidArgumentException('No active employee found with employee_code "'.trim($code).'".');
        }

        $dateYmd = $this->parseSpreadsheetDate($dateRaw);

        $checkIn = $this->parseSpreadsheetTime($this->rawCell($row, ['check_in_time', 'checkin', 'in']));
        $checkOut = $this->parseSpreadsheetTime($this->rawCell($row, ['check_out_time', 'checkout', 'out']));

        $statusRaw = $this->stringCell($row, ['status']);
        $status = $statusRaw !== ''
            ? str_replace([' ', '-'], '_', Str::lower(trim($statusRaw)))
            : 'present';
        if (! in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('status must be one of: '.implode(', ', self::STATUSES).'.');
        }

        $checkInNote = $this->stringCell($row, ['check_in_note', 'checkin_note']);
        $checkOutNote = $this->stringCell($row, ['check_out_note', 'checkout_note']);

        return [
            'employeeId' => (int) $employee->id,
            'attendanceDate' => $dateYmd,
            'checkInTime' => $checkIn,
            'checkOutTime' => $checkOut,
            'status' => $status,
            'checkInNote' => $checkInNote !== '' ? $checkInNote : null,
            'checkOutNote' => $checkOutNote !== '' ? $checkOutNote : null,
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
            throw new InvalidArgumentException('attendance_date is empty.');
        }

        if (is_numeric($value)) {
            $n = (float) $value;
            if ($n >= 1 && $n < 1000000) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($n))->format('Y-m-d');
            }
        }

        $s = trim((string) $value);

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

        return Carbon::parse('2000-01-01 '.$s)->format('H:i:s');
    }
}
