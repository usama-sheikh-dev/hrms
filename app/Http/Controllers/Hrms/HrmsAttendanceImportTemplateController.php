<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Exports\HrmsAttendanceImportTemplateExport;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class HrmsAttendanceImportTemplateController extends Controller
{
    public function download(): BinaryFileResponse
    {
        return Excel::download(
            new HrmsAttendanceImportTemplateExport,
            'hrms_attendance_import_template.xlsx'
        );
    }
}
