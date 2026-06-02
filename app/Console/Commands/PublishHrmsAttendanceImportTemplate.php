<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exports\HrmsAttendanceImportTemplateExport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Writes the same example workbook as the "Download template" link into public/download/
 * so you can share a physical file (optional; the app always generates the template on download).
 */
final class PublishHrmsAttendanceImportTemplate extends Command
{
    protected $signature = 'hrms:publish-attendance-import-template';

    protected $description = 'Write hrms_attendance_import_template.xlsx to public/download/';

    public function handle(): int
    {
        $dir = public_path('download');
        File::ensureDirectoryExists($dir);
        $path = $dir.DIRECTORY_SEPARATOR.'hrms_attendance_import_template.xlsx';

        $binary = Excel::raw(new HrmsAttendanceImportTemplateExport, ExcelFormat::XLSX);
        File::put($path, $binary);

        $this->info('Template written to: '.$path);

        return self::SUCCESS;
    }
}
