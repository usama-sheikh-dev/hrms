<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures hrms_employee_service_records exists and backfills from legacy posting rows.
 * Safe to re-run.
 */
class HrmsEmployeeServiceRecordsTableSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (! Schema::hasTable('hrms_employee_service_records')) {
            Schema::create('hrms_employee_service_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->string('sanctionedDesignation', 255)->nullable();
                $table->string('workingAsDesignation', 255)->nullable();
                $table->date('dateFrom')->nullable();
                $table->date('dateTo')->nullable();
                $table->boolean('isCurrent')->default(false);
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
                $table->index(['employeeId', 'isCurrent']);
            });
            $this->command?->info('HrmsEmployeeServiceRecordsTableSeeder: created hrms_employee_service_records.');
        }

        if (! Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        if (DB::table('hrms_employee_service_records')->exists()) {
            $this->command?->info('HrmsEmployeeServiceRecordsTableSeeder: service records already present; skip backfill.');

            return;
        }

        $orgColumns = array_values(array_filter([
            Schema::hasColumn('hrms_employee_postings', 'orgHeadId') ? 'orgHeadId' : null,
            Schema::hasColumn('hrms_employee_postings', 'orgRegionalOfficeId') ? 'orgRegionalOfficeId' : null,
            Schema::hasColumn('hrms_employee_postings', 'orgSubOfficeId') ? 'orgSubOfficeId' : null,
            Schema::hasColumn('hrms_employee_postings', 'orgWingId') ? 'orgWingId' : null,
            Schema::hasColumn('hrms_employee_postings', 'orgSectionId') ? 'orgSectionId' : null,
            Schema::hasColumn('hrms_employee_postings', 'orgSubSection1Id') ? 'orgSubSection1Id' : null,
            Schema::hasColumn('hrms_employee_postings', 'orgSubSection2Id') ? 'orgSubSection2Id' : null,
        ]));

        $query = DB::table('hrms_employee_postings')
            ->where(function ($q): void {
                $q->whereNotNull('sanctionedDesignation')
                    ->orWhereNotNull('workingAsDesignation');
            });

        if (Schema::hasColumn('hrms_employee_postings', 'designationId')) {
            $query->whereNull('designationId');
        }

        foreach ($orgColumns as $column) {
            $query->whereNull($column);
        }

        $rows = $query->orderBy('id')->get();
        $moved = 0;
        $idsToDelete = [];

        foreach ($rows as $row) {
            DB::table('hrms_employee_service_records')->insert([
                'employeeId' => (int) $row->employeeId,
                'sanctionedDesignation' => $row->sanctionedDesignation,
                'workingAsDesignation' => $row->workingAsDesignation,
                'dateFrom' => $row->dateFrom,
                'dateTo' => $row->dateTo,
                'isCurrent' => (bool) ($row->isCurrent ?? false),
                'createdAt' => $row->createdAt ?? now(),
                'updatedAt' => $row->updatedAt ?? now(),
            ]);
            $idsToDelete[] = (int) $row->id;
            $moved++;
        }

        if ($idsToDelete !== []) {
            foreach (array_chunk($idsToDelete, 200) as $chunk) {
                DB::table('hrms_employee_postings')->whereIn('id', $chunk)->delete();
            }
        }

        $this->command?->info("HrmsEmployeeServiceRecordsTableSeeder: moved {$moved} rows from postings.");
    }
}
