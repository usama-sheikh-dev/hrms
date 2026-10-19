<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `email_activity_logs` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_activity_logs')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `email_activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue_job_uuid` varchar(80) NOT NULL,
  `email_type` varchar(64) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `from_address` varchar(255) DEFAULT NULL,
  `from_name` varchar(255) DEFAULT NULL,
  `to_address` varchar(255) NOT NULL,
  `recipients_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`recipients_json`)),
  `status` varchar(20) NOT NULL DEFAULT \'pending\',
  `queued_at` timestamp NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `failed_at` timestamp NULL DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `mailable_class` varchar(255) DEFAULT NULL,
  `job_class` varchar(255) DEFAULT NULL,
  `related_type` varchar(255) DEFAULT NULL,
  `related_id` bigint(20) unsigned DEFAULT NULL,
  `institute_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_activity_logs_queue_job_uuid_unique` (`queue_job_uuid`),
  KEY `email_activity_logs_related_type_related_id_index` (`related_type`,`related_id`),
  KEY `email_activity_logs_status_index` (`status`),
  KEY `email_activity_logs_sent_at_index` (`sent_at`),
  KEY `email_activity_logs_email_type_index` (`email_type`),
  KEY `email_activity_logs_institute_id_index` (`institute_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('email_activity_logs');
    }
};
