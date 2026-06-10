<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exports\HrmsAttendanceDemoImportExport;
use App\Support\HrmsAttendanceDemoImportRows;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

final class GenerateHrmsAttendanceDemoImport extends Command
{
    protected $signature = 'hrms:generate-attendance-demo-import
                            {--employees=10 : Number of employees}
                            {--days=5 : Number of recent weekdays per employee}';

    protected $description = 'Generate a demo attendance import Excel file for active employees';

    public function handle(): int
    {
        $employeeLimit = max(1, (int) $this->option('employees'));
        $weekdayCount = max(1, (int) $this->option('days'));

        $rows = HrmsAttendanceDemoImportRows::build($employeeLimit, $weekdayCount);

        $dir = public_path('download');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'hrms_attendance_demo_import.xlsx';
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $binary = Excel::raw(new HrmsAttendanceDemoImportExport($rows), ExcelFormat::XLSX);
        file_put_contents($path, $binary);

        $employeeCount = count(array_unique(array_column($rows, 0)));

        $this->info('Generated '.$path);
        $this->line('Employees: '.$employeeCount.' · Rows: '.count($rows));
        $this->line('Import via Attendance → Import using the Data sheet.');

        return self::SUCCESS;
    }
}
