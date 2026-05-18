<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

final class HrmsAttendanceImportTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new HrmsAttendanceTemplateDataSheet,
            new HrmsAttendanceTemplateInstructionsSheet,
        ];
    }
}
