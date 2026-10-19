<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_attendance` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_attendance')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned DEFAULT NULL,
  `employeeName` varchar(200) DEFAULT NULL,
  `employeeTitle` varchar(150) DEFAULT NULL,
  `wing` varchar(150) DEFAULT NULL,
  `attendanceDate` date NOT NULL,
  `checkInTime` time DEFAULT NULL,
  `checkOutTime` time DEFAULT NULL,
  `totalHours` decimal(5,2) DEFAULT NULL,
  `attendanceTypeId` bigint(20) unsigned NOT NULL,
  `checkInNote` text DEFAULT NULL,
  `checkOutNote` text DEFAULT NULL,
  `markedBy` int(11) DEFAULT NULL COMMENT \'login.loginId when HR marks manually\',
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_attendance_markedby_foreign` (`markedBy`),
  KEY `hrms_attendance_employeeid_foreign` (`employeeId`),
  KEY `hrms_attendance_attendancetypeid_foreign` (`attendanceTypeId`),
  CONSTRAINT `hrms_attendance_attendancetypeid_foreign` FOREIGN KEY (`attendanceTypeId`) REFERENCES `hrms_attendance_types` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `hrms_attendance_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_attendance_markedby_foreign` FOREIGN KEY (`markedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_attendance');
    }
};
