<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_charges` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_charges')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_charges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `chargeTypeId` bigint(20) unsigned NOT NULL,
  `designationId` bigint(20) unsigned DEFAULT NULL,
  `officeScope` varchar(40) DEFAULT NULL,
  `placeOfPostingId` bigint(20) unsigned DEFAULT NULL,
  `orgHeadId` bigint(20) unsigned DEFAULT NULL,
  `orgRegionalOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgSubOfficeId` bigint(20) unsigned DEFAULT NULL,
  `orgWingId` bigint(20) unsigned DEFAULT NULL,
  `directorId` bigint(20) unsigned DEFAULT NULL,
  `deputyDirectorId` bigint(20) unsigned DEFAULT NULL,
  `assistantDirectorId` bigint(20) unsigned DEFAULT NULL,
  `startDate` date NOT NULL,
  `endDate` date DEFAULT NULL,
  `durationDays` int(10) unsigned DEFAULT NULL,
  `status` enum(\'active\',\'completed\',\'cancelled\') NOT NULL DEFAULT \'active\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_employee_charges_chargetypeid_foreign` (`chargeTypeId`),
  KEY `hrms_employee_charges_designationid_foreign` (`designationId`),
  KEY `hrms_employee_charges_employeeid_status_index` (`employeeId`,`status`),
  KEY `hrms_employee_charges_employeeid_enddate_index` (`employeeId`,`endDate`),
  CONSTRAINT `hrms_employee_charges_chargetypeid_foreign` FOREIGN KEY (`chargeTypeId`) REFERENCES `hrms_charge_types` (`id`),
  CONSTRAINT `hrms_employee_charges_designationid_foreign` FOREIGN KEY (`designationId`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hrms_employee_charges_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_charges');
    }
};
