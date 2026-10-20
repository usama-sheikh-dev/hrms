<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_budget_reappropriations` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_budget_reappropriations')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_budget_reappropriations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `hrmsBudgetId` bigint(20) unsigned NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `startDate` date DEFAULT NULL,
  `remarks` varchar(500) DEFAULT NULL,
  `createdByUserId` bigint(20) unsigned DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_fy_budget_reapp_budget_idx` (`hrmsBudgetId`),
  CONSTRAINT `hrms_budget_reapp_budget_fk` FOREIGN KEY (`hrmsBudgetId`) REFERENCES `hrms_budgets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_budget_reappropriations');
    }
};
