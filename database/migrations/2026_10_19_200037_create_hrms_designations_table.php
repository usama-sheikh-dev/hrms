<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_designations` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_designations')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_designations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeTypeId` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `payScaleId` bigint(20) unsigned DEFAULT NULL,
  `projectId` bigint(20) unsigned DEFAULT NULL,
  `orgTypeId` bigint(20) unsigned DEFAULT NULL,
  `status` enum(\'active\',\'inactive\') NOT NULL DEFAULT \'active\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_designations_projectid_foreign` (`projectId`),
  KEY `hrms_designations_employeetypeid_foreign` (`employeeTypeId`),
  KEY `hrms_designations_payscaleid_foreign` (`payScaleId`),
  KEY `hrms_designations_orgtypeid_foreign` (`orgTypeId`),
  CONSTRAINT `hrms_designations_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_designations_orgtypeid_foreign` FOREIGN KEY (`orgTypeId`) REFERENCES `hrms_org_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_designations_payscaleid_foreign` FOREIGN KEY (`payScaleId`) REFERENCES `hrms_pay_scales` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_designations_projectid_foreign` FOREIGN KEY (`projectId`) REFERENCES `hrms_projects` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_designations');
    }
};
