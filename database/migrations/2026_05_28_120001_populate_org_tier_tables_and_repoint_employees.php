<?php

declare(strict_types=1);

use App\Support\HrmsOrganogram;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_units')) {
            return;
        }

        // DDL (foreign keys) cannot run inside a MySQL transaction — implicit commit.
        $this->clearTierTables();
        $idMap = $this->importFromOrgUnits();
        $this->repointEmployeeOrgForeignKeys();
        $this->remapEmployeeOrgIds($idMap);
    }

    public function down(): void
    {
        // Employee FKs restored to hrms_org_units in a separate down migration if needed.
        $this->clearTierTables();
    }

    private function clearTierTables(): void
    {
        DB::table('hrms_org_unit_tier_map')->delete();
        DB::table('hrms_org_section_2')->delete();
        DB::table('hrms_org_section_1')->delete();
        DB::table('hrms_org_sections')->delete();
        DB::table('hrms_org_wings')->delete();
        DB::table('hrms_org_heads')->delete();
    }

    /**
     * @return array<int, array{level: string, tierId: int}>
     */
    private function importFromOrgUnits(): array
    {
        $rows = DB::table('hrms_org_units')->orderBy('id')->get();
        $byId = $rows->keyBy('id');
        $idMap = [];

        foreach ($rows as $row) {
            $level = (string) $row->level;
            $parentTierId = null;
            if ($row->parentId) {
                $parentMap = $idMap[(int) $row->parentId] ?? null;
                $parentTierId = $parentMap['tierId'] ?? null;
            }

            $payload = [
                'externalId' => $row->externalId,
                'code' => $row->code,
                'name' => $row->name,
                'sortOrder' => (int) $row->sortOrder,
                'isFixed' => (bool) $row->isFixed,
                'status' => $row->status,
                'createdAt' => $row->createdAt,
                'updatedAt' => $row->updatedAt,
            ];

            $tierId = match ($level) {
                HrmsOrganogram::LEVEL_HEAD => $this->insertHead($payload),
                HrmsOrganogram::LEVEL_WING => $this->insertWing($payload, $parentTierId, $row->legacyDepartmentId),
                HrmsOrganogram::LEVEL_SECTION => $this->insertSection($payload, $parentTierId),
                HrmsOrganogram::LEVEL_SUB_SECTION_1 => $this->insertSection1($payload, $parentTierId),
                HrmsOrganogram::LEVEL_SUB_SECTION_2 => $this->insertSection2($payload, $parentTierId),
                default => null,
            };

            if ($tierId === null) {
                continue;
            }

            $idMap[(int) $row->id] = ['level' => $level, 'tierId' => $tierId];

            DB::table('hrms_org_unit_tier_map')->insert([
                'orgUnitId' => $row->id,
                'level' => $level,
                'tierId' => $tierId,
                'createdAt' => now(),
            ]);
        }

        return $idMap;
    }

    /**
     * @param  array<int, array{level: string, tierId: int}>  $idMap
     */
    private function remapEmployeeOrgIds(array $idMap): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $employees = DB::table('hrms_employees')->get([
            'id',
            'orgHeadId',
            'orgWingId',
            'orgSectionId',
            'orgSubSection1Id',
            'orgSubSection2Id',
        ]);

        foreach ($employees as $emp) {
            $updates = [];
            foreach ([
                'orgHeadId' => HrmsOrganogram::LEVEL_HEAD,
                'orgWingId' => HrmsOrganogram::LEVEL_WING,
                'orgSectionId' => HrmsOrganogram::LEVEL_SECTION,
                'orgSubSection1Id' => HrmsOrganogram::LEVEL_SUB_SECTION_1,
                'orgSubSection2Id' => HrmsOrganogram::LEVEL_SUB_SECTION_2,
            ] as $column => $expectedLevel) {
                $old = $emp->{$column};
                if ($old === null) {
                    continue;
                }
                $mapped = $idMap[(int) $old] ?? null;
                if ($mapped && $mapped['level'] === $expectedLevel) {
                    $updates[$column] = $mapped['tierId'];
                }
            }
            if ($updates !== []) {
                DB::table('hrms_employees')->where('id', $emp->id)->update($updates);
            }
        }
    }

    private function repointEmployeeOrgForeignKeys(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            foreach (['orgHeadId', 'orgWingId', 'orgSectionId', 'orgSubSection1Id', 'orgSubSection2Id'] as $col) {
                if (Schema::hasColumn('hrms_employees', $col)) {
                    try {
                        $table->dropForeign([$col]);
                    } catch (\Throwable) {
                        // FK name may differ per environment.
                    }
                }
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->foreign('orgHeadId')
                ->references('id')->on('hrms_org_heads')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('orgWingId')
                ->references('id')->on('hrms_org_wings')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('orgSectionId')
                ->references('id')->on('hrms_org_sections')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('orgSubSection1Id')
                ->references('id')->on('hrms_org_section_1')
                ->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('orgSubSection2Id')
                ->references('id')->on('hrms_org_section_2')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function insertHead(array $payload): int
    {
        return (int) DB::table('hrms_org_heads')->insertGetId($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function insertWing(array $payload, ?int $headId, mixed $legacyDepartmentId): int
    {
        $payload['headId'] = $headId;
        $payload['legacyDepartmentId'] = $legacyDepartmentId;

        return (int) DB::table('hrms_org_wings')->insertGetId($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function insertSection(array $payload, ?int $wingId): int
    {
        $payload['wingId'] = $wingId;

        return (int) DB::table('hrms_org_sections')->insertGetId($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function insertSection1(array $payload, ?int $sectionId): int
    {
        $payload['sectionId'] = $sectionId;

        return (int) DB::table('hrms_org_section_1')->insertGetId($payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function insertSection2(array $payload, ?int $section1Id): int
    {
        $payload['section1Id'] = $section1Id;

        return (int) DB::table('hrms_org_section_2')->insertGetId($payload);
    }
};
