<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_employee_education_technical_qualifications` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employee_education_technical_qualifications')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_employee_education_technical_qualifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `educationId` bigint(20) unsigned NOT NULL,
  `name` varchar(500) NOT NULL,
  `sortOrder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `createdAt` timestamp NULL DEFAULT NULL,
  `updatedAt` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hrms_edu_tech_edu_sort_idx` (`educationId`,`sortOrder`),
  CONSTRAINT `hrms_edu_tech_edu_fk` FOREIGN KEY (`educationId`) REFERENCES `hrms_employee_educations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_employee_education_technical_qualifications');
    }
};
