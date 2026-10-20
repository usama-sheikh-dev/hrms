<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_postings` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_postings')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_postings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `employeeTypeId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `directorId` bigint(20) unsigned DEFAULT NULL,
  `deputyDirectorId` bigint(20) unsigned DEFAULT NULL,
  `assistantDirectorId` bigint(20) unsigned DEFAULT NULL,
  `reportingSeatId` bigint(20) unsigned DEFAULT NULL,
  `placeOfPostingId` bigint(20) unsigned DEFAULT NULL,
  `dateFrom` date DEFAULT NULL,
  `dateTo` date DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `opsEnabled` tinyint(1) NOT NULL DEFAULT 0,
  `opsDesignationId` bigint(20) unsigned DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `isCurrent` tinyint(1) NOT NULL DEFAULT 0,
  `postedBy` int(11) DEFAULT NULL COMMENT \'login.loginId\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_postings_employeeid_foreign` (`employeeId`),
  KEY `hrms_employee_postings_designationid_foreign` (`designationId`),
  KEY `hrms_employee_postings_orgsectionid_foreign` (`directorId`),
  KEY `hrms_employee_postings_orgheadid_foreign` (`orgHeadId`),
  KEY `hrms_employee_postings_orgregionalofficeid_foreign` (`orgRegionalOfficeId`),
  KEY `hrms_employee_postings_orgsubofficeid_foreign` (`orgSubOfficeId`),
  KEY `hrms_employee_postings_orgwingid_foreign` (`orgWingId`),
  KEY `hrms_employee_postings_orgsubsection1id_foreign` (`deputyDirectorId`),
  KEY `hrms_employee_postings_orgsubsection2id_foreign` (`assistantDirectorId`),
  KEY `hrms_employee_postings_centreid_foreign` (`placeOfPostingId`),
  KEY `hrms_employee_postings_opsdesignationid_foreign` (`opsDesignationId`),
  KEY `hrms_employee_postings_employeetypeid_foreign` (`employeeTypeId`),
  KEY `hrms_employee_postings_postedby_foreign` (`postedBy`),
  CONSTRAINT `hrms_employee_postings_assistantdirectorid_foreign` FOREIGN KEY (`assistantDirectorId`) REFERENCES `hrms_org_assistant_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_deputydirectorid_foreign` FOREIGN KEY (`deputyDirectorId`) REFERENCES `hrms_org_deputy_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_directorid_foreign` FOREIGN KEY (`directorId`) REFERENCES `hrms_org_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_opsdesignationid_foreign` FOREIGN KEY (`opsDesignationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgheadid_foreign` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgregionalofficeid_foreign` FOREIGN KEY (`orgRegionalOfficeId`) REFERENCES `hrms_org_regional_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgsubofficeid_foreign` FOREIGN KEY (`orgSubOfficeId`) REFERENCES `hrms_org_sub_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_orgwingid_foreign` FOREIGN KEY (`orgWingId`) REFERENCES `hrms_org_wings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_placeofpostingid_foreign` FOREIGN KEY (`placeOfPostingId`) REFERENCES `hrms_offices` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_postings_postedby_foreign` FOREIGN KEY (`postedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_postings');
    }
};
