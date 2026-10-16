<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Convert autoFilledDate from boolean/tinyint to enum('yes','no').
 * No-op when the column is already an enum (fresh installs of the prior migration).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_charge_types')
            || ! Schema::hasColumn('hrms_charge_types', 'autoFilledDate')
        ) {
            return;
        }

        $columnType = $this->columnType('hrms_charge_types', 'autoFilledDate');
        if ($columnType !== null && str_contains(strtolower($columnType), 'enum')) {
            return;
        }

        // Widen to string first so values can be rewritten safely.
        DB::statement("ALTER TABLE `hrms_charge_types` MODIFY `autoFilledDate` VARCHAR(3) NOT NULL DEFAULT 'no'");

        DB::table('hrms_charge_types')
            ->whereIn('autoFilledDate', ['1', 'true', 'yes'])
            ->update(['autoFilledDate' => 'yes']);

        DB::table('hrms_charge_types')
            ->whereNotIn('autoFilledDate', ['yes'])
            ->update(['autoFilledDate' => 'no']);

        DB::statement("ALTER TABLE `hrms_charge_types` MODIFY `autoFilledDate` ENUM('yes', 'no') NOT NULL DEFAULT 'no'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_charge_types')
            || ! Schema::hasColumn('hrms_charge_types', 'autoFilledDate')
        ) {
            return;
        }

        $columnType = $this->columnType('hrms_charge_types', 'autoFilledDate');
        if ($columnType !== null && ! str_contains(strtolower($columnType), 'enum')) {
            return;
        }

        DB::statement("ALTER TABLE `hrms_charge_types` MODIFY `autoFilledDate` VARCHAR(3) NOT NULL DEFAULT 'no'");

        DB::table('hrms_charge_types')
            ->where('autoFilledDate', 'yes')
            ->update(['autoFilledDate' => '1']);

        DB::table('hrms_charge_types')
            ->where('autoFilledDate', '!=', '1')
            ->update(['autoFilledDate' => '0']);

        DB::statement('ALTER TABLE `hrms_charge_types` MODIFY `autoFilledDate` TINYINT(1) NOT NULL DEFAULT 0');
    }

    private function columnType(string $table, string $column): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS columnType
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
             LIMIT 1',
            [$table, $column],
        );

        return $row !== null ? (string) ($row->columnType ?? '') : null;
    }
};
