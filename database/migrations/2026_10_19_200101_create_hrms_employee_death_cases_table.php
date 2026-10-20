<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_death_cases` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_death_cases')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_death_cases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `dateOfDeath` date NOT NULL,
  `placeOfDeath` varchar(255) DEFAULT NULL,
  `deathCauseId` bigint(20) unsigned DEFAULT NULL,
  `deathCertificateNo` varchar(100) DEFAULT NULL,
  `intimationDate` date DEFAULT NULL,
  `caseReference` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `documentPath` varchar(500) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_death_case_emp_date_idx` (`employeeId`,`dateOfDeath`),
  KEY `hrms_employee_death_cases_deathcauseid_foreign` (`deathCauseId`),
  CONSTRAINT `hrms_employee_death_cases_deathcauseid_foreign` FOREIGN KEY (`deathCauseId`) REFERENCES `hrms_death_cause` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_employee_death_cases_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_death_cases');
    }
};
