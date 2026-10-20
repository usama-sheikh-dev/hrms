<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_sanctioned_strength_allocations` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_sanctioned_strength_allocations')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_sanctioned_strength_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sanctionedStrengthId` bigint(20) unsigned NOT NULL,
  `officeScope` varchar(40) NOT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `seats` int(10) unsigned NOT NULL DEFAULT 0,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_ss_alloc_parent_sort_idx` (`sanctionedStrengthId`,`sortOrder`),
  KEY `hrms_ss_alloc_head_fk` (`orgHeadId`),
  KEY `hrms_ss_alloc_ro_fk` (`orgRegionalOfficeId`),
  KEY `hrms_ss_alloc_so_fk` (`orgSubOfficeId`),
  CONSTRAINT `hrms_ss_alloc_head_fk` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_alloc_parent_fk` FOREIGN KEY (`sanctionedStrengthId`) REFERENCES `hrms_sanctioned_strengths` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_alloc_ro_fk` FOREIGN KEY (`orgRegionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_ss_alloc_so_fk` FOREIGN KEY (`orgSubOfficeId`) REFERENCES `hrms_org_sub_offices` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_sanctioned_strength_allocations');
    }
};
