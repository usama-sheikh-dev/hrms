<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_posts` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_posts')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `postCode` varchar(50) DEFAULT NULL,
  `designationId` bigint(20) unsigned NOT NULL,
  `sanctionedStrengthId` bigint(20) unsigned DEFAULT NULL,
  `payScaleGrade` varchar(50) DEFAULT NULL,
  `centreId` bigint(20) unsigned DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `sectionId` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `quotaType` varchar(50) DEFAULT NULL,
  `sanctionedDate` date DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_posts_designationid_foreign` (`designationId`),
  KEY `hrms_posts_sectionid_foreign` (`sectionId`),
  KEY `hrms_posts_orgheadid_foreign` (`orgHeadId`),
  KEY `hrms_posts_orgregionalofficeid_foreign` (`orgRegionalOfficeId`),
  KEY `hrms_posts_orgsubofficeid_foreign` (`orgSubOfficeId`),
  KEY `hrms_posts_centreid_foreign` (`centreId`),
  KEY `hrms_posts_ss_id_idx` (`sanctionedStrengthId`),
  CONSTRAINT `hrms_posts_centreid_foreign` FOREIGN KEY (`centreId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_orgheadid_foreign` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_orgregionalofficeid_foreign` FOREIGN KEY (`orgRegionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_orgsubofficeid_foreign` FOREIGN KEY (`orgSubOfficeId`) REFERENCES `hrms_org_sub_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_posts_ss_fk` FOREIGN KEY (`sanctionedStrengthId`) REFERENCES `hrms_sanctioned_strengths` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_posts');
    }
};
