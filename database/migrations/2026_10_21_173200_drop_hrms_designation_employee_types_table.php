<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the redundant designation↔employment-type pivot.
 *
 * Catalog membership is owned exclusively by hrms_designations.employeeTypeId
 * (one designation → one employment type). Regular/Deputation sharing uses twin
 * designation rows, not multi-type pivot tags.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        // Safety backfill: if any designation only had a pivot link, copy it to the FK
        // before dropping (prefer the lowest employeeTypeId when multiple exist).
        if (Schema::hasTable('hrms_designations')
            && Schema::hasColumn('hrms_designations', 'employeeTypeId')) {
            $orphanLinks = DB::table('hrms_designation_employee_types as p')
                ->join('hrms_designations as d', 'd.id', '=', 'p.designationId')
                ->whereNull('d.employeeTypeId')
                ->select('p.designationId', DB::raw('MIN(p.employeeTypeId) as employeeTypeId'))
                ->groupBy('p.designationId')
                ->get();

            foreach ($orphanLinks as $link) {
                DB::table('hrms_designations')
                    ->where('id', (int) $link->designationId)
                    ->whereNull('employeeTypeId')
                    ->update(['employeeTypeId' => (int) $link->employeeTypeId]);
            }
        }

        Schema::dropIfExists('hrms_designation_employee_types');
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_designation_employee_types')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_designation_employee_types` (
  `designationId` bigint(20) unsigned NOT NULL,
  `employeeTypeId` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`designationId`,`employeeTypeId`),
  KEY `hrms_designation_employee_types_employeetypeid_foreign` (`employeeTypeId`),
  CONSTRAINT `hrms_designation_employee_types_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_designation_employee_types_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // Restore 1:1 pivot rows from the designation FK.
        if (Schema::hasTable('hrms_designations')
            && Schema::hasColumn('hrms_designations', 'employeeTypeId')) {
            $rows = DB::table('hrms_designations')
                ->whereNotNull('employeeTypeId')
                ->get(['id', 'employeeTypeId']);

            foreach ($rows as $row) {
                DB::table('hrms_designation_employee_types')->insertOrIgnore([
                    'designationId' => (int) $row->id,
                    'employeeTypeId' => (int) $row->employeeTypeId,
                ]);
            }
        }
    }
};
