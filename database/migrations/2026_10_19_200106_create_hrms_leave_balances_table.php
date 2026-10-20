<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_leave_balances` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_leave_balances')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_leave_balances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employeeId` bigint(20) unsigned NOT NULL,
  `leaveTypeId` bigint(20) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `totalDays` smallint(5) unsigned NOT NULL,
  `usedDays` smallint(5) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `remainingDays` int(11) GENERATED ALWAYS AS (`totalDays` - `usedDays`) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hrms_leave_balances_emp_type_year_unique` (`employeeId`,`leaveTypeId`,`year`),
  KEY `hrms_leave_balances_leavetypeid_foreign` (`leaveTypeId`),
  CONSTRAINT `hrms_leave_balances_employeeid_foreign` FOREIGN KEY (`employeeId`) REFERENCES `hrms_employees` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `hrms_leave_balances_leavetypeid_foreign` FOREIGN KEY (`leaveTypeId`) REFERENCES `hrms_leave_types` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_leave_balances');
    }
};
