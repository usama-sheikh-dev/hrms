<?php

declare(strict_types=1);

use App\Support\HrmsOfficeScope;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Retire officeScope string columns: org tiers use officeId; postings use centreId.
 * Accessors keep reading officeScope as the catalog type for UI/compat.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $orgTables = [
        'hrms_org_units',
        'hrms_org_wings',
        'hrms_org_directors',
        'hrms_org_deputy_directors',
        'hrms_org_assistant_directors',
    ];

    public function up(): void
    {
        $this->backfillOrgOfficeIds();
        $this->backfillPostingCentreIds();
        $this->rebuildWingsUniqueIndex();
        $this->dropOfficeScopeColumns();
    }

    public function down(): void
    {
        foreach ($this->orgTables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'officeScope')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $col = $blueprint->string('officeScope', 50)->nullable();
                if (Schema::hasColumn($table, 'officeId')) {
                    $col->after('officeId');
                }
            });

            $this->restoreScopeFromOfficeId($table, 'officeId');
        }

        if (Schema::hasTable('hrms_employee_postings') && ! Schema::hasColumn('hrms_employee_postings', 'officeScope')) {
            Schema::table('hrms_employee_postings', function (Blueprint $blueprint): void {
                $blueprint->string('officeScope', 50)->nullable()->after('centreId');
            });
            $this->restoreScopeFromOfficeId('hrms_employee_postings', 'centreId');
        }

        if (Schema::hasTable('hrms_org_wings')
            && Schema::hasColumn('hrms_org_wings', 'officeScope')
            && ! $this->indexExists('hrms_org_wings', 'hrms_org_wings_parent_name_unique')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->unique(
                    ['officeScope', 'headId', 'regionalOfficeId', 'subOfficeId', 'name'],
                    'hrms_org_wings_parent_name_unique'
                );
            });
        }
    }

    private function backfillOrgOfficeIds(): void
    {
        $typeToId = $this->typeToOfficeIdMap();

        foreach ($this->orgTables as $table) {
            if (! Schema::hasTable($table)
                || ! Schema::hasColumn($table, 'officeId')
                || ! Schema::hasColumn($table, 'officeScope')) {
                continue;
            }

            foreach ($typeToId as $type => $officeId) {
                DB::table($table)
                    ->where('officeScope', $type)
                    ->whereNull('officeId')
                    ->update(['officeId' => $officeId]);
            }

            if ($typeToId->has(HrmsOfficeScope::REGIONAL_OFFICE)) {
                DB::table($table)
                    ->where('officeScope', HrmsOfficeScope::REGIONAL_AND_SUB)
                    ->whereNull('officeId')
                    ->update(['officeId' => $typeToId[HrmsOfficeScope::REGIONAL_OFFICE]]);
            }
        }
    }

    private function backfillPostingCentreIds(): void
    {
        if (! Schema::hasTable('hrms_employee_postings')
            || ! Schema::hasColumn('hrms_employee_postings', 'centreId')
            || ! Schema::hasColumn('hrms_employee_postings', 'officeScope')) {
            return;
        }

        $typeToId = $this->typeToOfficeIdMap();

        foreach ($typeToId as $type => $officeId) {
            DB::table('hrms_employee_postings')
                ->where('officeScope', $type)
                ->whereNull('centreId')
                ->update(['centreId' => $officeId]);
        }

        if ($typeToId->has(HrmsOfficeScope::REGIONAL_OFFICE)) {
            DB::table('hrms_employee_postings')
                ->where('officeScope', HrmsOfficeScope::REGIONAL_AND_SUB)
                ->whereNull('centreId')
                ->update(['centreId' => $typeToId[HrmsOfficeScope::REGIONAL_OFFICE]]);
        }
    }

    private function rebuildWingsUniqueIndex(): void
    {
        if (! Schema::hasTable('hrms_org_wings') || ! Schema::hasColumn('hrms_org_wings', 'officeId')) {
            return;
        }

        $this->dropIndexIfExists('hrms_org_wings', 'hrms_org_wings_parent_name_unique');

        if (! $this->indexExists('hrms_org_wings', 'hrms_org_wings_parent_name_unique')) {
            Schema::table('hrms_org_wings', function (Blueprint $table): void {
                $table->unique(
                    ['officeId', 'headId', 'regionalOfficeId', 'subOfficeId', 'name'],
                    'hrms_org_wings_parent_name_unique'
                );
            });
        }
    }

    private function dropOfficeScopeColumns(): void
    {
        foreach ($this->orgTables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'officeScope')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('officeScope');
            });
        }

        if (Schema::hasTable('hrms_employee_postings')
            && Schema::hasColumn('hrms_employee_postings', 'officeScope')) {
            Schema::table('hrms_employee_postings', function (Blueprint $blueprint): void {
                $blueprint->dropColumn('officeScope');
            });
        }
    }

    private function restoreScopeFromOfficeId(string $table, string $fkColumn): void
    {
        if (! Schema::hasColumn($table, $fkColumn) || ! Schema::hasColumn($table, 'officeScope')) {
            return;
        }

        $typeToId = $this->typeToOfficeIdMap();

        foreach ($typeToId as $type => $officeId) {
            DB::table($table)
                ->where($fkColumn, $officeId)
                ->whereNull('officeScope')
                ->update(['officeScope' => $type]);
        }
    }

    /**
     * @return \Illuminate\Support\Collection<string, int>
     */
    private function typeToOfficeIdMap()
    {
        if (! Schema::hasTable('hrms_offices')) {
            return collect();
        }

        return DB::table('hrms_offices')
            ->whereIn('type', [
                HrmsOfficeScope::HEAD_OFFICE,
                HrmsOfficeScope::REGIONAL_OFFICE,
                HrmsOfficeScope::SUB_OFFICE,
                HrmsOfficeScope::ADMIN_POOL,
            ])
            ->pluck('id', 'type');
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropUnique($indexName);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        return collect(DB::select('SHOW INDEX FROM '.$table.' WHERE Key_name = ?', [$indexName]))
            ->isNotEmpty();
    }
};
