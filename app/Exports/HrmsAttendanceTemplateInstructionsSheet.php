<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

final class HrmsAttendanceTemplateInstructionsSheet implements FromArray, WithTitle
{
    public function title(): string
    {
        return 'Instructions';
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            ['HRMS attendance import'],
            [''],
            ['Use the "Data" sheet only for import. Row 1 must be the header row (do not rename columns).'],
            ['employee_code — required. Must match an active employee\'s employeeCode (case-insensitive).'],
            ['attendance_date — required. Use YYYY-MM-DD or a normal Excel date cell.'],
            ['check_in_time, check_out_time — optional. 12-hour (e.g. 9:00 AM) or 24-hour (09:00), or Excel time cells.'],
            ['status — optional. One of: present, absent, late, half_day, on_leave (default: present).'],
            ['check_in_note, check_out_note — optional.'],
            [''],
            ['Example rows use DEMO001 / DEMO002; replace with real codes from your system before importing.'],
            ['Re-importing the same employee_code + attendance_date updates the existing row.'],
        ];
    }
}
