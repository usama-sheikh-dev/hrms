<?php

declare(strict_types=1);

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

final class HrmsAttendanceImportTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new HrmsAttendanceImportDataSheet([
                ['Shahzad Ahmad', 'Deputy Director', 'Accreditation & Certification', '17/06/2026', '', '', 'Absent'],
                ['Abdul Wadood', 'Naib Qasid', 'Accreditation & Certification', '17/06/2026', '8:29:25 AM', '', 'Late'],
            ]),
            new HrmsAttendanceTemplateInstructionsSheet,
        ];
    }
}
