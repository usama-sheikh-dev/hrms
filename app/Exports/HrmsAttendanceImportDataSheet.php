<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

final class HrmsAttendanceImportDataSheet implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  list<list<string|int|float>>  $rows
     */
    public function __construct(private readonly array $rows) {}

    public function title(): string
    {
        return 'Data';
    }

    /**
     * @return list<list<string|int|float>>
     */
    public function array(): array
    {
        return $this->rows;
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
