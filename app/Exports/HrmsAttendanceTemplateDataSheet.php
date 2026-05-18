<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

final class HrmsAttendanceTemplateDataSheet implements FromArray, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'Data';
    }

    /**
     * @return list<list<string|int|float>>
     */
    public function array(): array
    {
        $today = now()->format('Y-m-d');

        return [
            ['DEMO001', $today, '09:00', '17:00', 'present', '', ''],
            ['DEMO002', $today, '09:30', '', 'late', 'Sample check-in note', ''],
        ];
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'employee_code',
            'attendance_date',
            'check_in_time',
            'check_out_time',
            'status',
            'check_in_note',
            'check_out_note',
        ];
    }
}
