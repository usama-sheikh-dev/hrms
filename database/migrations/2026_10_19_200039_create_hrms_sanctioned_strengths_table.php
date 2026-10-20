<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_sanctioned_strengths` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_sanctioned_strengths')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_sanctioned_strengths` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeTypeId` bigint(20) unsigned DEFAULT NULL,
  `projectId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned NOT NULL,
  `sanctioned` int(10) unsigned NOT NULL DEFAULT 0,
  `remarks` text DEFAULT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum(\'active\',\'inactive\') NOT NULL DEFAULT \'active\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_ss_status_sort_idx` (`status`,`sortOrder`),
  KEY `hrms_ss_designation_fk` (`designationId`),
  KEY `hrms_ss_project_fk` (`projectId`),
  KEY `hrms_ss_type_designation_project_idx` (`employeeTypeId`,`designationId`,`projectId`),
  KEY `hrms_ss_type_status_sort_idx` (`employeeTypeId`,`status`,`sortOrder`),
  CONSTRAINT `hrms_ss_designation_fk` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_employee_type_fk` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_project_fk` FOREIGN KEY (`projectId`) REFERENCES `hrms_projects` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_sanctioned_strengths');
    }
};
