<?php

declare(strict_types=1);

use App\Support\HrmsOfficeScope;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Restore hrms_offices to 4 concrete types (Head / Regional / Sub / Admin).
 * Add officeId FK on organogram tables; keep officeScope in sync (dual-write).
 * Organogram UI continues to merge Regional + Sub as one dropdown option in code.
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
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        $this->ensureFourOfficeTypes();
        $this->retireRegionalAndSubCatalogRow();
        $this->addOfficeIdColumns();
        $this->backfillOfficeIds();
    }

    public function down(): void
    {
        foreach ($this->orgTables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'officeId')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropForeign(['officeId']);
            });

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('officeId');
            });
        }
    }

    private function ensureFourOfficeTypes(): void
    {
        $types = [
            ['type' => HrmsOfficeScope::HEAD_OFFICE, 'name' => 'Head Office', 'sortOrder' => 1],
            ['type' => HrmsOfficeScope::REGIONAL_OFFICE, 'name' => 'Regional Office', 'sortOrder' => 2],
            ['type' => HrmsOfficeScope::SUB_OFFICE, 'name' => 'Sub Office', 'sortOrder' => 3],
            ['type' => HrmsOfficeScope::ADMIN_POOL, 'name' => 'Admin Pool', 'sortOrder' => 4],
        ];

        foreach ($types as $row) {
            $existing = DB::table('hrms_offices')->where('type', $row['type'])->first();
            $payload = [
                'name' => $row['name'],
                'sortOrder' => $row['sortOrder'],
                'updatedAt' => now(),
            ];
            if (Schema::hasColumn('hrms_offices', 'status')) {
                $payload['status'] = 'active';
            }
            if (Schema::hasColumn('hrms_offices', 'isActive')) {
                $payload['isActive'] = true;
            }
            if (Schema::hasColumn('hrms_offices', 'isFixed')) {
                $payload['isFixed'] = true;
            }

            if ($existing) {
                DB::table('hrms_offices')->where('id', $existing->id)->update($payload);
            } else {
                $payload['type'] = $row['type'];
                $payload['createdAt'] = now();
                DB::table('hrms_offices')->insert($payload);
            }
        }
    }

    private function retireRegionalAndSubCatalogRow(): void
    {
        $mergedId = DB::table('hrms_offices')
            ->where('type', HrmsOfficeScope::REGIONAL_AND_SUB)
            ->value('id');

        if ($mergedId === null) {
            return;
        }

        $regionalId = DB::table('hrms_offices')
            ->where('type', HrmsOfficeScope::REGIONAL_OFFICE)
            ->value('id');

        if ($regionalId !== null) {
            foreach (['hrms_posts', 'hrms_employee_postings'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'centreId')) {
                    DB::table($table)
                        ->where('centreId', $mergedId)
                        ->update(['centreId' => $regionalId, 'updatedAt' => now()]);
                }
            }
        }

        if (Schema::hasColumn('hrms_offices', 'parentId')) {
            DB::table('hrms_offices')
                ->where('parentId', $mergedId)
                ->update(['parentId' => null]);
        }

        DB::table('hrms_offices')->where('id', $mergedId)->delete();
    }

    private function addOfficeIdColumns(): void
    {
        foreach ($this->orgTables as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'officeId')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                $col = $blueprint->unsignedBigInteger('officeId')->nullable();
                if (Schema::hasColumn($table, 'officeScope')) {
                    $col->after('officeScope');
                }
                $blueprint->foreign('officeId')
                    ->references('id')
                    ->on('hrms_offices')
                    ->nullOnDelete();
            });
        }
    }

    private function backfillOfficeIds(): void
    {
        $typeToId = DB::table('hrms_offices')
            ->whereIn('type', [
                HrmsOfficeScope::HEAD_OFFICE,
                HrmsOfficeScope::REGIONAL_OFFICE,
                HrmsOfficeScope::SUB_OFFICE,
                HrmsOfficeScope::ADMIN_POOL,
            ])
            ->pluck('id', 'type');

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

            // Legacy UI value if any rows still have it.
            if ($typeToId->has(HrmsOfficeScope::REGIONAL_OFFICE)) {
                DB::table($table)
                    ->where('officeScope', HrmsOfficeScope::REGIONAL_AND_SUB)
                    ->whereNull('officeId')
                    ->update([
                        'officeId' => $typeToId[HrmsOfficeScope::REGIONAL_OFFICE],
                        'officeScope' => HrmsOfficeScope::REGIONAL_OFFICE,
                    ]);
            }
        }
    }
};
