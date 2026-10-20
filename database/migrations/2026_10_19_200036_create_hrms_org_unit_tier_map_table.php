<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_org_unit_tier_map` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_org_unit_tier_map')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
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
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_org_unit_tier_map');
    }
};
