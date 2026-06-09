<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

final class HrmsAttendanceDemoImportExport implements WithMultipleSheets
{
    /**
     * @param  list<list<string|int|float>>  $rows
     */
    public function __construct(private readonly array $rows) {}

    public function sheets(): array
    {
        return [
            new HrmsAttendanceImportDataSheet($this->rows),
            new HrmsAttendanceTemplateInstructionsSheet,
        ];
    }
}
