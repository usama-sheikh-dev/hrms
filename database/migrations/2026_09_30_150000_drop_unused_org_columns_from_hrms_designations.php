<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drop unused organogram / role columns from hrms_designations.
 * Placement lives on employees/posts; designations keep projectId.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const DROP_COLUMNS = [
        'roleLevelCode',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'orgSectionId',
        'orgSubSection1Id',
        'orgSubSection2Id',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        $this->dropForeignKeysOnColumns(self::DROP_COLUMNS);

        $existing = array_values(array_filter(
            self::DROP_COLUMNS,
            static fn (string $col): bool => Schema::hasColumn('hrms_designations', $col),
        ));

        if ($existing === []) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table) use ($existing): void {
            $table->dropColumn($existing);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_designations', 'roleLevelCode')) {
                $table->string('roleLevelCode', 20)->nullable()->after('timeScaleDate');
            }
            if (! Schema::hasColumn('hrms_designations', 'orgHeadId')) {
                $table->unsignedBigInteger('orgHeadId')->nullable()->after('status');
            }
            if (! Schema::hasColumn('hrms_designations', 'orgRegionalOfficeId')) {
                $table->unsignedBigInteger('orgRegionalOfficeId')->nullable()->after('orgHeadId');
            }
            if (! Schema::hasColumn('hrms_designations', 'orgSubOfficeId')) {
                $table->unsignedBigInteger('orgSubOfficeId')->nullable()->after('orgRegionalOfficeId');
            }
            if (! Schema::hasColumn('hrms_designations', 'orgWingId')) {
                $table->unsignedBigInteger('orgWingId')->nullable()->after('orgSubOfficeId');
            }
            if (! Schema::hasColumn('hrms_designations', 'orgSectionId')) {
                $table->unsignedBigInteger('orgSectionId')->nullable()->after('orgWingId');
            }
            if (! Schema::hasColumn('hrms_designations', 'orgSubSection1Id')) {
                $table->unsignedBigInteger('orgSubSection1Id')->nullable()->after('orgSectionId');
            }
            if (! Schema::hasColumn('hrms_designations', 'orgSubSection2Id')) {
                $table->unsignedBigInteger('orgSubSection2Id')->nullable()->after('orgSubSection1Id');
            }
        });
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropForeignKeysOnColumns(array $columns): void
    {
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $constraints = DB::select("
            SELECT DISTINCT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'hrms_designations'
              AND COLUMN_NAME IN ({$placeholders})
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ", $columns);

        foreach ($constraints as $row) {
            $name = (string) ($row->CONSTRAINT_NAME ?? '');
            if ($name === '') {
                continue;
            }
            DB::statement('ALTER TABLE `hrms_designations` DROP FOREIGN KEY `'.$name.'`');
        }
    }
};
