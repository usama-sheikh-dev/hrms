<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_jobs` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_jobs')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `jobCode` varchar(40) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `bps` varchar(20) DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `responsibilities` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `preferredSkills` text DEFAULT NULL,
  `benefits` text DEFAULT NULL,
  `applicationInstructions` text DEFAULT NULL,
  `applicationEmail` varchar(150) DEFAULT NULL,
  `publishChannelJobPortal` tinyint(1) NOT NULL DEFAULT 0,
  `publishChannelNavttc` tinyint(1) NOT NULL DEFAULT 0,
  `publishChannelMedia` tinyint(1) NOT NULL DEFAULT 0,
  `location` varchar(150) DEFAULT NULL,
  `appointmentModeId` bigint(20) unsigned DEFAULT NULL,
  `experienceLevelId` bigint(20) unsigned DEFAULT NULL,
  `minimumExperienceYears` tinyint(3) unsigned DEFAULT NULL,
  `closesAt` date DEFAULT NULL,
  `positionsCount` int(10) unsigned NOT NULL DEFAULT 1,
  `status` enum(\'draft\',\'open\') NOT NULL DEFAULT \'draft\',
  `publishedAt` timestamp NULL DEFAULT NULL,
  `postedBy` int(11) DEFAULT NULL COMMENT \'login.loginId\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_jobs_jobcode_unique` (`jobCode`),
  KEY `hrms_jobs_postedby_foreign` (`postedBy`),
  KEY `hrms_jobs_orgwingid_foreign` (`orgWingId`),
  KEY `hrms_jobs_appointmentmodeid_foreign` (`appointmentModeId`),
  KEY `hrms_jobs_experiencelevelid_foreign` (`experienceLevelId`),
  CONSTRAINT `hrms_jobs_appointmentmodeid_foreign` FOREIGN KEY (`appointmentModeId`) REFERENCES `hrms_job_appointment_modes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_jobs_experiencelevelid_foreign` FOREIGN KEY (`experienceLevelId`) REFERENCES `hrms_job_experience_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_jobs_orgwingid_foreign` FOREIGN KEY (`orgWingId`) REFERENCES `hrms_org_wings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_jobs_postedby_foreign` FOREIGN KEY (`postedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_jobs');
    }
};
