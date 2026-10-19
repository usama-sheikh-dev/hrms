<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_house_requisitions` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_house_requisitions')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_house_requisitions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `remainingPeriodOfDeputationService` varchar(100) DEFAULT NULL,
  `typeOfAccommodation` varchar(30) NOT NULL,
  `accommodationAllottedBy` varchar(50) DEFAULT NULL,
  `allottedAccommodationAddress` varchar(500) DEFAULT NULL,
  `standardRentRatePerMonth` decimal(12,2) DEFAULT NULL,
  `paidFromDate` date DEFAULT NULL,
  `paidToDate` date DEFAULT NULL,
  `standardRentPaidPeriod` varchar(100) DEFAULT NULL,
  `hiringType` varchar(50) DEFAULT NULL,
  `nameOfOwner` varchar(255) DEFAULT NULL,
  `hiredHouseAddress` varchar(500) DEFAULT NULL,
  `periodOfLeaseAgreementYears` tinyint(3) unsigned DEFAULT NULL,
  `startDateOfLeaseAgreement` date DEFAULT NULL,
  `endDateOfLeaseAgreement` date DEFAULT NULL,
  `hiringRate` decimal(12,2) DEFAULT NULL,
  `hiringPaidFromDate` date DEFAULT NULL,
  `hiringPaidToDate` date DEFAULT NULL,
  `amountPaidForThePeriod` decimal(12,2) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_house_req_emp_type_idx` (`employeeId`,`typeOfAccommodation`),
  CONSTRAINT `hrms_employee_house_requisitions_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_house_requisitions');
    }
};
