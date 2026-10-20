<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_disciplinary_actions` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_disciplinary_actions')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_disciplinary_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `penaltyTypeId` bigint(20) unsigned DEFAULT NULL,
  `penaltyId` bigint(20) unsigned DEFAULT NULL,
  `actionType` varchar(100) NOT NULL,
  `actionDate` date DEFAULT NULL,
  `authority` varchar(255) DEFAULT NULL,
  `severity` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_disciplinary_actions_employeeid_foreign` (`employeeId`),
  KEY `hrms_employee_disciplinary_actions_penaltytypeid_foreign` (`penaltyTypeId`),
  KEY `hrms_employee_disciplinary_actions_penaltyid_foreign` (`penaltyId`),
  CONSTRAINT `hrms_employee_disciplinary_actions_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_disciplinary_actions_penaltyid_foreign` FOREIGN KEY (`penaltyId`) REFERENCES `hrms_penalties` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_disciplinary_actions_penaltytypeid_foreign` FOREIGN KEY (`penaltyTypeId`) REFERENCES `hrms_penalty_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_disciplinary_actions');
    }
};
