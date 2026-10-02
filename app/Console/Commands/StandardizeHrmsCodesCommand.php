<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\HrmsCodeGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class StandardizeHrmsCodesCommand extends Command
{
    protected $signature = 'hrms:standardize-codes
                            {--dry-run : Show what would be updated without writing}';

    protected $description = 'Rewrite display Code columns to PREFIX-#### (employees, jobs, posts). Skips semantic catalogs and org units.';

    public function handle(): int
    {
        if ($this->option('dry-run')) {
            $this->warn('Dry run — no changes written.');
        }

        $results = [];

        if (! $this->option('dry-run')) {
            $results['employees'] = HrmsCodeGenerator::regenerateTable('hrms_employees', 'employeeCode', 'EMP');
            $results['jobs'] = HrmsCodeGenerator::regenerateTable('hrms_jobs', 'jobCode', 'JOB');
            $results['posts'] = HrmsCodeGenerator::regenerateTable('hrms_posts', 'postCode', 'POST');
        } else {
            $results = [
                'employees' => Schema::hasTable('hrms_employees') ? (int) \DB::table('hrms_employees')->count() : 0,
                'jobs' => Schema::hasTable('hrms_jobs') ? (int) \DB::table('hrms_jobs')->count() : 0,
                'posts' => Schema::hasTable('hrms_posts') ? (int) \DB::table('hrms_posts')->count() : 0,
            ];
        }

        foreach ($results as $label => $count) {
            $this->line(sprintf('  %-12s %d row(s)', $label, $count));
        }

        $this->info('Skipped (semantic keys left unchanged): employee types, leave types, attendance types, charge types, office types, accommodation types, org units.');

        return self::SUCCESS;
    }
}
