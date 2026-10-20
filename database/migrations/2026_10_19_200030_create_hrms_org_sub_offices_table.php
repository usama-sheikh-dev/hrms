<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_org_sub_offices` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_org_sub_offices')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_org_sub_offices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `regionalOfficeId` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `isFixed` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum(\'active\',\'inactive\') NOT NULL DEFAULT \'active\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_org_sub_offices_regionalofficeid_name_unique` (`regionalOfficeId`,`name`),
  KEY `hrms_org_sub_offices_regionalofficeid_status_index` (`regionalOfficeId`,`status`),
  CONSTRAINT `hrms_org_sub_offices_regionalofficeid_foreign` FOREIGN KEY (`regionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_org_sub_offices');
    }
};
