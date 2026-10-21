<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drops the legacy organogram mirror tables. The Filament Organization UI now reads and writes
 * the tier tables (hrms_org_heads, hrms_org_wings, …) exclusively.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('hrms_org_unit_tier_map');

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Schema::dropIfExists('hrms_org_units');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * Recreates the empty legacy tables (schema only, no data) as in the original create migrations.
     */
    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        if (! Schema::hasTable('hrms_org_units')) {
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
        }

        if (! Schema::hasTable('hrms_org_unit_tier_map')) {
            DB::statement('CREATE TABLE `hrms_org_unit_tier_map` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `orgUnitId` bigint(20) unsigned NOT NULL,
  `level` enum(\'head\',\'regional_office\',\'sub_office\',\'wing\',\'section\',\'sub_section_1\',\'sub_section_2\') NOT NULL,
  `tierId` bigint(20) unsigned NOT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_unit_tier_map_orgunitid_unique` (`orgUnitId`),
  KEY `hrms_org_unit_tier_map_level_tierid_index` (`level`,`tierId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};
