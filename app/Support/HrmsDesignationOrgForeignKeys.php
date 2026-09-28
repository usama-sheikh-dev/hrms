<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures hrms_designations org placement columns FK to organogram tier tables.
 *
 * Older DBs (and migrate runs before heads were seeded) may still FK these columns
 * to legacy hrms_org_units, which breaks designation seeders that write wing IDs.
 */
final class HrmsDesignationOrgForeignKeys
{
    /** @var array<string, string> */
    public const COLUMN_TABLES = [
        'orgHeadId' => 'hrms_org_heads',
        'orgWingId' => 'hrms_org_wings',
        'orgSectionId' => 'hrms_org_directors',
        'orgSubSection1Id' => 'hrms_org_deputy_directors',
        'orgSubSection2Id' => 'hrms_org_assistant_directors',
    ];

    /**
     * @return bool true when a repair was applied
     */
    public static function ensureTierForeignKeys(): bool
    {
        if (! Schema::hasTable('hrms_designations')) {
            return false;
        }

        foreach (self::COLUMN_TABLES as $tierTable) {
            if (! Schema::hasTable($tierTable)) {
                return false;
            }
        }

        if (self::alreadyPointsToTierTables()) {
            return false;
        }

        self::nullInvalidTierReferences();
        self::dropOrgForeignKeys();
        self::addTierForeignKeys();

        return true;
    }

    public static function alreadyPointsToTierTables(): bool
    {
        $refs = self::currentReferences();
        if ($refs === []) {
            return false;
        }

        foreach (self::COLUMN_TABLES as $column => $tierTable) {
            if (($refs[$column] ?? null) !== $tierTable) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string> column => referenced table
     */
    public static function currentReferences(): array
    {
        if (! Schema::hasTable('hrms_designations')) {
            return [];
        }

        $rows = DB::select("
            SELECT COLUMN_NAME, REFERENCED_TABLE_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'hrms_designations'
              AND COLUMN_NAME IN ('orgHeadId', 'orgWingId', 'orgSectionId', 'orgSubSection1Id', 'orgSubSection2Id')
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        $out = [];
        foreach ($rows as $row) {
            $column = (string) ($row->COLUMN_NAME ?? '');
            $table = (string) ($row->REFERENCED_TABLE_NAME ?? '');
            if ($column !== '' && $table !== '') {
                $out[$column] = $table;
            }
        }

        return $out;
    }

    private static function nullInvalidTierReferences(): void
    {
        foreach (self::COLUMN_TABLES as $column => $tierTable) {
            if (! Schema::hasColumn('hrms_designations', $column)) {
                continue;
            }

            $ids = DB::table($tierTable)->pluck('id')->all();
            $query = DB::table('hrms_designations')->whereNotNull($column);
            if ($ids === []) {
                $query->update([$column => null]);
            } else {
                $query->whereNotIn($column, $ids)->update([$column => null]);
            }
        }
    }

    private static function dropOrgForeignKeys(): void
    {
        $constraints = DB::select("
            SELECT DISTINCT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'hrms_designations'
              AND COLUMN_NAME IN ('orgHeadId', 'orgWingId', 'orgSectionId', 'orgSubSection1Id', 'orgSubSection2Id')
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        foreach ($constraints as $row) {
            $name = (string) ($row->CONSTRAINT_NAME ?? '');
            if ($name === '') {
                continue;
            }
            DB::statement('ALTER TABLE `hrms_designations` DROP FOREIGN KEY `'.$name.'`');
        }
    }

    private static function addTierForeignKeys(): void
    {
        Schema::table('hrms_designations', function (Blueprint $table): void {
            foreach (self::COLUMN_TABLES as $column => $tierTable) {
                if (! Schema::hasColumn('hrms_designations', $column) || ! Schema::hasTable($tierTable)) {
                    continue;
                }

                $table->foreign($column)
                    ->references('id')->on($tierTable)
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }
}
