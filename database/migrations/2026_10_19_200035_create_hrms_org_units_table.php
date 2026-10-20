<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_org_units` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_org_units')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_org_units` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `externalId` varchar(64) NOT NULL,
  `level` enum(\'head\',\'regional_office\',\'sub_office\',\'wing\',\'section\',\'sub_section_1\',\'sub_section_2\') NOT NULL,
  `officeId` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `parentId` bigint(20) unsigned DEFAULT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum(\'active\',\'inactive\') NOT NULL DEFAULT \'active\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_units_externalid_unique` (`externalId`),
  KEY `hrms_org_units_parentid_level_status_index` (`parentId`,`level`,`status`),
  KEY `hrms_org_units_officeid_foreign` (`officeId`),
  CONSTRAINT `hrms_org_units_officeid_foreign` FOREIGN KEY (`officeId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_org_units_parentid_foreign` FOREIGN KEY (`parentId`) REFERENCES `hrms_org_units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_org_units');
    }
};
