<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_designation_employee_types` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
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
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_designation_employee_types');
    }
};
