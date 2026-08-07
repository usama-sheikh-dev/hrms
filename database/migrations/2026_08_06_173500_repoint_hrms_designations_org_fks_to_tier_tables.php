<?php

declare(strict_types=1);

use App\Support\HrmsDesignationOrgForeignKeys;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Designation org columns were originally FK'd to legacy hrms_org_units, while the
 * app/seeders use tier tables (hrms_org_heads / hrms_org_wings / …). That mismatch
 * breaks seeding (e.g. orgWingId=1 exists in wings but not in org_units).
 */
return new class extends Migration
{
    public function up(): void
    {
        HrmsDesignationOrgForeignKeys::ensureTierForeignKeys();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations') || ! Schema::hasTable('hrms_org_units')) {
            return;
        }

        foreach (array_keys(HrmsDesignationOrgForeignKeys::COLUMN_TABLES) as $column) {
            if (! Schema::hasColumn('hrms_designations', $column)) {
                continue;
            }

            $ids = DB::table('hrms_org_units')->pluck('id')->all();
            $query = DB::table('hrms_designations')->whereNotNull($column);
            if ($ids === []) {
                $query->update([$column => null]);
            } else {
                $query->whereNotIn($column, $ids)->update([$column => null]);
            }
        }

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

        Schema::table('hrms_designations', function ($table): void {
            foreach (array_keys(HrmsDesignationOrgForeignKeys::COLUMN_TABLES) as $column) {
                if (! Schema::hasColumn('hrms_designations', $column)) {
                    continue;
                }

                $table->foreign($column)
                    ->references('id')->on('hrms_org_units')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            }
        });
    }
};
