<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_regular` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_regular')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_regular` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `governmentServiceEntryDate` date DEFAULT NULL,
  `quotaId` bigint(20) unsigned DEFAULT NULL,
  `dateOfRetirement` date DEFAULT NULL,
  `previousDepartmentName` varchar(255) DEFAULT NULL,
  `previousDesignationWithBps` varchar(255) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_regular_employeeid_unique` (`employeeId`),
  KEY `hrms_employee_regular_quotaid_foreign` (`quotaId`),
  CONSTRAINT `hrms_employee_regular_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_regular_quotaid_foreign` FOREIGN KEY (`quotaId`) REFERENCES `hrms_quotas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_regular');
    }
};
