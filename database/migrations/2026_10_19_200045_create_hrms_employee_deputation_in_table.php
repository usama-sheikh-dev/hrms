<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_deputation_in` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_deputation_in')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_deputation_in` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `parentOffice` varchar(255) DEFAULT NULL,
  `parentOfficeDesignation` varchar(255) DEFAULT NULL,
  `parentOfficePayScale` varchar(100) DEFAULT NULL,
  `occupationalGroupCtp` varchar(255) DEFAULT NULL,
  `governmentServiceEntryDate` date DEFAULT NULL,
  `dateOfRetirement` date DEFAULT NULL,
  `initialDeputationPeriodYears` int(10) unsigned DEFAULT NULL,
  `deputationCompletionDate` date DEFAULT NULL,
  `payScaleInNavttc` varchar(100) DEFAULT NULL,
  `firstTimePostingInNavttc` varchar(10) DEFAULT NULL,
  `deputationTermNumber` varchar(20) DEFAULT NULL,
  `deputationFileNo` varchar(100) DEFAULT NULL,
  `extensionFurtherPeriodYears` int(10) unsigned DEFAULT NULL,
  `extendedWithEffectFrom` date DEFAULT NULL,
  `dateOfExpiryOfDeputation` date DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employee_deputation_in_employeeid_unique` (`employeeId`),
  CONSTRAINT `hrms_employee_deputation_in_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_deputation_in');
    }
};
