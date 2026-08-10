<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Rewrites display Code columns to PREFIX-####.
 * Does not touch semantic catalog codes (employee/leave/attendance/charge/office types).
 */
class HrmsStandardizeCodesSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('hrms:standardize-codes');
        $output = trim(Artisan::output());
        if ($output !== '') {
            $this->command?->getOutput()?->writeln($output);
        }
    }
}
