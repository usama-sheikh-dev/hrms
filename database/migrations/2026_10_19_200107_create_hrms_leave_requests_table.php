<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_leave_requests` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_leave_requests')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_leave_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `leaveTypeId` bigint(20) unsigned NOT NULL,
  `lfpSubType` varchar(32) DEFAULT NULL,
  `lfpOtherDetail` text DEFAULT NULL,
  `exPakistanPurpose` text DEFAULT NULL,
  `startDate` date NOT NULL,
  `endDate` date NOT NULL,
  `totalDays` smallint(5) unsigned NOT NULL,
  `reason` text DEFAULT NULL,
  `attachmentFileName` varchar(255) DEFAULT NULL,
  `attachmentFilePath` varchar(500) DEFAULT NULL,
  `recordedByName` varchar(150) DEFAULT NULL,
  `entrySource` varchar(20) NOT NULL DEFAULT \'request\',
  `status` enum(\'pending\',\'approved\',\'rejected\',\'cancelled\') NOT NULL DEFAULT \'pending\',
  `approvedBy` int(11) DEFAULT NULL COMMENT \'login.loginId\',
  `approvalNote` text DEFAULT NULL,
  `approvedAt` timestamp NULL DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_leave_requests_employeeid_foreign` (`employeeId`),
  KEY `hrms_leave_requests_leavetypeid_foreign` (`leaveTypeId`),
  KEY `hrms_leave_requests_approvedby_foreign` (`approvedBy`),
  CONSTRAINT `hrms_leave_requests_approvedby_foreign` FOREIGN KEY (`approvedBy`) REFERENCES `login` (`loginId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `hrms_leave_requests_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_leave_requests_leavetypeid_foreign` FOREIGN KEY (`leaveTypeId`) REFERENCES `hrms_leave_types` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_leave_requests');
    }
};
