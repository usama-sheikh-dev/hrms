<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline final schema for `tbl_ref_district` (squashed from prior incremental migrations).
 * Source: nvqf_main_db_19_oct_2026 SHOW CREATE TABLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_ref_district')) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('CREATE TABLE `tbl_ref_district` (
  `districtId` int(11) NOT NULL AUTO_INCREMENT,
  `districtName` varchar(50) DEFAULT NULL,
  `population` int(11) DEFAULT NULL,
  `male_pop` int(11) DEFAULT NULL,
  `female_pop` int(11) DEFAULT NULL,
  `regionId` int(11) DEFAULT NULL,
  `provinceId` int(11) DEFAULT NULL,
  `longitute` varchar(255) DEFAULT NULL,
  `latitute` varchar(255) DEFAULT NULL,
  `divisionId` int(11) DEFAULT NULL,
  `isActive` int(11) DEFAULT NULL,
  `createdAt` timestamp NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`districtId`),
  KEY `districtId` (`districtId`),
  KEY `provinceId` (`provinceId`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_ref_district');
    }
};
