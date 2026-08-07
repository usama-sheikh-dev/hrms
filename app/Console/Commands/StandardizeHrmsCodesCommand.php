<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\HrmsOrgUnit;
use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Services\HrmsCodeGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class StandardizeHrmsCodesCommand extends Command
{
    protected $signature = 'hrms:standardize-codes
                            {--dry-run : Show what would be updated without writing}';

    protected $description = 'Rewrite display Code columns to PREFIX-#### (employees, org units, jobs, projects, posts). Skips semantic catalogs.';

    public function handle(HrmsOrganogramTierSync $tierSync): int
    {
        if ($this->option('dry-run')) {
            $this->warn('Dry run — no changes written.');
        }

        $results = [];

        if (! $this->option('dry-run')) {
            $results['employees'] = HrmsCodeGenerator::regenerateTable('hrms_employees', 'employeeCode', 'EMP');
            $results['org_units'] = HrmsCodeGenerator::regenerateTable(
                'hrms_org_units',
                'code',
                static fn (object $row): string => HrmsCodeGenerator::prefixForOrgLevel((string) ($row->level ?? 'org')),
                'id',
                4,
                ['level'],
            );

            if (Schema::hasTable('hrms_org_units') && HrmsOrgUnit::query()->exists()) {
                $this->info('Syncing org tier codes from unified org units…');
                HrmsOrgUnit::query()->orderBy('id')->each(function (HrmsOrgUnit $unit) use ($tierSync): void {
                    $tierSync->syncOrgUnit($unit);
                });
            }

            $results['jobs'] = HrmsCodeGenerator::regenerateTable('hrms_jobs', 'jobCode', 'JOB');
            $results['projects'] = HrmsCodeGenerator::regenerateTable('hrms_projects', 'code', 'PROJ');
            $results['posts'] = HrmsCodeGenerator::regenerateTable('hrms_posts', 'postCode', 'POST');
        } else {
            $results = [
                'employees' => Schema::hasTable('hrms_employees') ? (int) \DB::table('hrms_employees')->count() : 0,
                'org_units' => Schema::hasTable('hrms_org_units') ? (int) \DB::table('hrms_org_units')->count() : 0,
                'jobs' => Schema::hasTable('hrms_jobs') ? (int) \DB::table('hrms_jobs')->count() : 0,
                'projects' => Schema::hasTable('hrms_projects') ? (int) \DB::table('hrms_projects')->count() : 0,
                'posts' => Schema::hasTable('hrms_posts') ? (int) \DB::table('hrms_posts')->count() : 0,
            ];
        }

        foreach ($results as $label => $count) {
            $this->line(sprintf('  %-12s %d row(s)', $label, $count));
        }

        $this->info('Skipped (semantic keys left unchanged): employee types, leave types, attendance types, charge types, office types, accommodation types.');

        return self::SUCCESS;
    }
}
