<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_budgets` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_budgets')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_budgets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category` enum(\'medical\',\'house\') NOT NULL,
  `startDate` date DEFAULT NULL,
  `endDate` date DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `isActive` tinyint(1) NOT NULL DEFAULT 0,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_fy_budgets_category_active_idx` (`category`,`isActive`),
  KEY `hrms_fy_budgets_category_effective_idx` (`category`,`startDate`),
  KEY `hrms_fy_budgets_category_effective_to_idx` (`category`,`endDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_budgets');
    }
};
