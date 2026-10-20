<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employees` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employees')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `empNumber` varchar(50) DEFAULT NULL COMMENT \'Official emp # if different from employeeCode\',
  `employeeCode` varchar(20) NOT NULL,
  `fullName` varchar(200) DEFAULT NULL,
  `fatherName` varchar(150) DEFAULT NULL,
  `maritalStatus` enum(\'single\',\'married\') DEFAULT NULL,
  `spouseName` varchar(150) DEFAULT NULL,
  `spouseInService` enum(\'yes\',\'no\') DEFAULT NULL,
  `spouseDepartment` varchar(150) DEFAULT NULL,
  `spouseCity` varchar(100) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `officialEmail` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `officePhone` varchar(20) DEFAULT NULL,
  `emergencyContactNumber` varchar(20) DEFAULT NULL,
  `emergencyContactName` varchar(150) DEFAULT NULL,
  `emergencyContactRelationship` varchar(100) DEFAULT NULL,
  `dualNationality` enum(\'yes\',\'no\') DEFAULT NULL,
  `dualNationalityCountry` varchar(100) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `passportNo` varchar(50) DEFAULT NULL,
  `dateOfBirth` date DEFAULT NULL,
  `gender` int(10) unsigned DEFAULT NULL,
  `bloodGroup` varchar(10) DEFAULT NULL,
  `chronicDisease` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `permanentAddress` text DEFAULT NULL,
  `bankBranchName` varchar(255) DEFAULT NULL,
  `accountTitle` varchar(150) DEFAULT NULL,
  `accountNumberIban` varchar(50) DEFAULT NULL,
  `profilePhoto` varchar(255) DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `directorId` bigint(20) unsigned DEFAULT NULL,
  `deputyDirectorId` bigint(20) unsigned DEFAULT NULL,
  `assistantDirectorId` bigint(20) unsigned DEFAULT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `employeeTypeId` bigint(20) unsigned NOT NULL,
  `joiningDate` date NOT NULL,
  `status` enum(\'active\',\'inactive\',\'suspended\',\'resigned\') NOT NULL DEFAULT \'active\',
  `inactiveReason` text DEFAULT NULL,
  `inactiveDate` date DEFAULT NULL,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `specialization` varchar(255) DEFAULT NULL,
  `domicileProvinceId` int(11) DEFAULT NULL,
  `domicileDistrictId` int(11) DEFAULT NULL,
  `placeOfBirth` varchar(150) DEFAULT NULL,
  `qualificationId` int(11) DEFAULT NULL,
  `technicalQualification` varchar(500) DEFAULT NULL,
  `degreeName` varchar(255) DEFAULT NULL,
  `uid` int(11) DEFAULT NULL COMMENT \'login.loginId\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_employees_employeecode_unique` (`employeeCode`),
  UNIQUE KEY `hrms_employees_email_unique` (`email`),
  UNIQUE KEY `hrms_employees_empNumber_unique` (`empNumber`),
  KEY `hrms_employees_designationid_foreign` (`designationId`),
  KEY `hrms_employees_domicileprovinceid_foreign` (`domicileProvinceId`),
  KEY `hrms_employees_qualificationid_foreign` (`qualificationId`),
  KEY `hrms_employees_employeetypeid_foreign` (`employeeTypeId`),
  KEY `hrms_employees_orgheadid_foreign` (`orgHeadId`),
  KEY `hrms_employees_orgwingid_foreign` (`orgWingId`),
  KEY `hrms_employees_orgsectionid_foreign` (`directorId`),
  KEY `hrms_employees_orgsubsection1id_foreign` (`deputyDirectorId`),
  KEY `hrms_employees_orgsubsection2id_foreign` (`assistantDirectorId`),
  KEY `hrms_employees_domiciledistrictid_foreign` (`domicileDistrictId`),
  KEY `hrms_employees_uid_foreign` (`uid`),
  CONSTRAINT `hrms_employees_assistantdirectorid_foreign` FOREIGN KEY (`assistantDirectorId`) REFERENCES `hrms_org_assistant_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_deputydirectorid_foreign` FOREIGN KEY (`deputyDirectorId`) REFERENCES `hrms_org_deputy_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_directorid_foreign` FOREIGN KEY (`directorId`) REFERENCES `hrms_org_directors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_domiciledistrictid_foreign` FOREIGN KEY (`domicileDistrictId`) REFERENCES `tbl_ref_district` (`districtId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_domicileprovinceid_foreign` FOREIGN KEY (`domicileProvinceId`) REFERENCES `tbl_ref_province` (`provinceId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_employeetypeid_foreign` FOREIGN KEY (`employeeTypeId`) REFERENCES `hrms_employee_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_orgheadid_foreign` FOREIGN KEY (`orgHeadId`) REFERENCES `hrms_org_heads` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_orgwingid_foreign` FOREIGN KEY (`orgWingId`) REFERENCES `hrms_org_wings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_qualificationid_foreign` FOREIGN KEY (`qualificationId`) REFERENCES `hrms_qualifications` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_employees_uid_foreign` FOREIGN KEY (`uid`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employees');
    }
};
