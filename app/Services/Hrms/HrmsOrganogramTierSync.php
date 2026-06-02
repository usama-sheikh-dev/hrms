<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use App\Support\HrmsOrganogram;
use Illuminate\Support\Facades\DB;

final class HrmsOrganogramTierSync
{
    /**
     * Seed tier tables from nested tree (used by seeder).
     *
     * @param  array<string, mixed>  $tree
     */
    public function seedTree(array $tree, \Illuminate\Support\Collection $departmentByCode): void
    {
        DB::transaction(function () use ($tree, $departmentByCode): void {
            $this->clearTiers();
            $this->seedNode($tree, null, $departmentByCode);
            $this->rebuildUnifiedOrgUnits();
        });
    }

    public function rebuildUnifiedOrgUnits(): void
    {
        DB::transaction(function (): void {
            DB::table('hrms_org_unit_tier_map')->delete();
            HrmsOrgUnit::query()->delete();

            foreach (HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->get() as $head) {
                $orgId = $this->createUnifiedUnit(
                    HrmsOrganogram::LEVEL_HEAD,
                    $head->externalId,
                    $head->code,
                    $head->name,
                    null,
                    null,
                    $head->sortOrder,
                    $head->isFixed,
                    $head->status,
                );
                $this->mapTier($orgId, HrmsOrganogram::LEVEL_HEAD, $head->id);

                foreach ($head->wings()->orderBy('sortOrder')->orderBy('id')->get() as $wing) {
                    $wingOrgId = $this->createUnifiedUnit(
                        HrmsOrganogram::LEVEL_WING,
                        $wing->externalId,
                        $wing->code,
                        $wing->name,
                        $orgId,
                        $wing->legacyDepartmentId,
                        $wing->sortOrder,
                        $wing->isFixed,
                        $wing->status,
                    );
                    $this->mapTier($wingOrgId, HrmsOrganogram::LEVEL_WING, $wing->id);

                    foreach ($wing->sections()->orderBy('sortOrder')->orderBy('id')->get() as $section) {
                        $secOrgId = $this->createUnifiedUnit(
                            HrmsOrganogram::LEVEL_SECTION,
                            $section->externalId,
                            $section->code,
                            $section->name,
                            $wingOrgId,
                            null,
                            $section->sortOrder,
                            $section->isFixed,
                            $section->status,
                        );
                        $this->mapTier($secOrgId, HrmsOrganogram::LEVEL_SECTION, $section->id);

                        foreach ($section->section1Units()->orderBy('sortOrder')->orderBy('id')->get() as $ss1) {
                            $ss1OrgId = $this->createUnifiedUnit(
                                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                                $ss1->externalId,
                                $ss1->code,
                                $ss1->name,
                                $secOrgId,
                                null,
                                $ss1->sortOrder,
                                $ss1->isFixed,
                                $ss1->status,
                            );
                            $this->mapTier($ss1OrgId, HrmsOrganogram::LEVEL_SUB_SECTION_1, $ss1->id);

                            foreach ($ss1->section2Units()->orderBy('sortOrder')->orderBy('id')->get() as $ss2) {
                                $ss2OrgId = $this->createUnifiedUnit(
                                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                                    $ss2->externalId,
                                    $ss2->code,
                                    $ss2->name,
                                    $ss1OrgId,
                                    null,
                                    $ss2->sortOrder,
                                    $ss2->isFixed,
                                    $ss2->status,
                                );
                                $this->mapTier($ss2OrgId, HrmsOrganogram::LEVEL_SUB_SECTION_2, $ss2->id);
                            }
                        }
                    }
                }
            }
        });
    }

    private function clearTiers(): void
    {
        HrmsOrgSection2::query()->delete();
        HrmsOrgSection1::query()->delete();
        HrmsOrgSection::query()->delete();
        HrmsOrgWing::query()->delete();
        HrmsOrgHead::query()->delete();
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function seedNode(
        array $node,
        ?int $parentTierId,
        \Illuminate\Support\Collection $departmentByCode,
        int $sort = 0,
    ): void {
        $level = (string) ($node['level'] ?? '');
        $legacyDepartmentId = null;
        if ($level === HrmsOrganogram::LEVEL_WING && ! empty($node['legacyDepartmentCode'])) {
            $dept = $departmentByCode->get(strtoupper((string) $node['legacyDepartmentCode']));
            $legacyDepartmentId = $dept?->id;
        }

        $payload = [
            'externalId' => $node['id'],
            'code' => $node['code'],
            'name' => $node['name'],
            'sortOrder' => $sort,
            'isFixed' => HrmsOrganogram::isFixedLevel($level),
            'status' => 'active',
        ];

        match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query()->create($payload),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->create([
                ...$payload,
                'headId' => $parentTierId,
                'legacyDepartmentId' => $legacyDepartmentId,
            ]),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()->create([
                ...$payload,
                'wingId' => $parentTierId,
            ]),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()->create([
                ...$payload,
                'sectionId' => $parentTierId,
            ]),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()->create([
                ...$payload,
                'section1Id' => $parentTierId,
            ]),
            default => null,
        };

        $tierId = match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query()->where('externalId', $node['id'])->value('id'),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->where('externalId', $node['id'])->value('id'),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()->where('externalId', $node['id'])->value('id'),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()->where('externalId', $node['id'])->value('id'),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()->where('externalId', $node['id'])->value('id'),
            default => null,
        };

        foreach ($node['children'] ?? [] as $i => $child) {
            $this->seedNode($child, $tierId ? (int) $tierId : null, $departmentByCode, $i);
        }
    }

    private function createUnifiedUnit(
        string $level,
        string $externalId,
        string $code,
        string $name,
        ?int $parentId,
        ?int $legacyDepartmentId,
        int $sortOrder,
        bool $isFixed,
        string $status,
    ): int {
        $unit = HrmsOrgUnit::query()->create([
            'externalId' => $externalId,
            'level' => $level,
            'code' => $code,
            'name' => $name,
            'parentId' => $parentId,
            'legacyDepartmentId' => $legacyDepartmentId,
            'sortOrder' => $sortOrder,
            'isFixed' => $isFixed,
            'status' => $status,
        ]);

        return (int) $unit->id;
    }

    private function mapTier(int $orgUnitId, string $level, int $tierId): void
    {
        DB::table('hrms_org_unit_tier_map')->insert([
            'orgUnitId' => $orgUnitId,
            'level' => $level,
            'tierId' => $tierId,
            'createdAt' => now(),
        ]);
    }
}
