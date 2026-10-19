<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `hrms_knowledge_articles` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `hrms_knowledge_articles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `categoryId` bigint(20) unsigned DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `body` longtext NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT \'draft\',
  `publishedAt` timestamp NULL DEFAULT NULL,
  `sortOrder` int(10) unsigned NOT NULL DEFAULT 0,
  `createdByUserId` bigint(20) unsigned DEFAULT NULL,
  `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `hrms_knowledge_articles_status_publishedat_index` (`status`,`publishedAt`),
  KEY `hrms_knowledge_articles_categoryid_foreign` (`categoryId`),
  CONSTRAINT `hrms_knowledge_articles_categoryid_foreign` FOREIGN KEY (`categoryId`) REFERENCES `hrms_knowledge_articles_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_knowledge_articles');
    }
};
