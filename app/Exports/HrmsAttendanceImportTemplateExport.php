<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

final class HrmsAttendanceImportTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $today = now()->format('Y-m-d');

        return [
            new HrmsAttendanceImportDataSheet([
                ['DEMO001', $today, '9:00 AM', '5:00 PM', 'present', '', ''],
                ['DEMO002', $today, '9:30 AM', '5:30 PM', 'late', 'Sample check-in note', ''],
            ]),
            new HrmsAttendanceTemplateInstructionsSheet,
        ];
    }
}
