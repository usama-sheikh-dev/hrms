<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_org_assistant_directors` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_org_assistant_directors')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_org_assistant_directors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deputyDirectorId` bigint(20) unsigned NOT NULL,
  `officeId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `departmentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum(\'active\',\'inactive\') NOT NULL DEFAULT \'active\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_org_assistant_directors_officeid_foreign` (`officeId`),
  KEY `hrms_org_assistant_directors_designationid_foreign` (`designationId`),
  KEY `hrms_org_assistant_directors_departmentid_foreign` (`departmentId`),
  KEY `hrms_org_assistant_directors_deputydirectorid_status_index` (`deputyDirectorId`,`status`),
  CONSTRAINT `hrms_org_assistant_directors_departmentid_foreign` FOREIGN KEY (`departmentId`) REFERENCES `hrms_org_departements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_assistant_directors_deputydirectorid_foreign` FOREIGN KEY (`deputyDirectorId`) REFERENCES `hrms_org_deputy_directors` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_assistant_directors_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_org_assistant_directors_officeid_foreign` FOREIGN KEY (`officeId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_org_assistant_directors');
    }
};
