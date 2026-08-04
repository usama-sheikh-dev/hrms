<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Support\Facades\DB;

final class HrmsOrganogramTierSync
{
    /**
     * Upsert tier tree from seed data without deleting existing tier rows (safe for live DB).
     *
     * @param  array<string, mixed>  $tree
     */
    public function upsertTree(array $tree): void
    {
        DB::transaction(function () use ($tree): void {
            $this->upsertNode($tree, null, null);
            $this->rebuildUnifiedOrgUnits();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $offices
     */
    public function upsertRegionalOffices(array $offices): void
    {
        $headId = HrmsOrgHead::query()
            ->where('externalId', HrmsOrganogram::DEFAULT_HEAD_EXTERNAL_ID)
            ->value('id');

        if (! $headId) {
            return;
        }

        DB::transaction(function () use ($offices, $headId): void {
            foreach ($offices as $sort => $office) {
                HrmsOrgRegionalOffice::query()->updateOrCreate(
                    ['externalId' => $office['id']],
                    [
                        'headId' => $headId,
                        'code' => $office['code'],
                        'name' => $office['name'],
                        'sortOrder' => $sort,
                        'isFixed' => false,
                        'status' => 'active',
                    ],
                );

                $roId = HrmsOrgRegionalOffice::query()
                    ->where('externalId', $office['id'])
                    ->value('id');

                $sub = $office['subOffice'] ?? null;
                if ($roId && is_array($sub)) {
                    HrmsOrgSubOffice::query()->updateOrCreate(
                        ['externalId' => $sub['id']],
                        [
                            'regionalOfficeId' => $roId,
                            'code' => $sub['code'],
                            'name' => $sub['name'],
                            'sortOrder' => 0,
                            'isFixed' => false,
                            'status' => 'active',
                        ],
                    );
                }
            }

            $this->rebuildUnifiedOrgUnits();
        });
    }

    /**
     * Upsert regional / sub office wing trees (does not modify HQ head_office wings).
     *
     * @param  list<array{parentExternalId: string, officeScope: string, wings: list<array<string, mixed>>}>  $branches
     */
    public function upsertRegionalBranches(array $branches): void
    {
        DB::transaction(function () use ($branches): void {
            foreach ($branches as $branch) {
                $scope = (string) $branch['officeScope'];
                $parentExternalId = (string) $branch['parentExternalId'];

                $parentTierId = match ($scope) {
                    HrmsOfficeScope::REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()
                        ->where('externalId', $parentExternalId)
                        ->value('id'),
                    HrmsOfficeScope::SUB_OFFICE => HrmsOrgSubOffice::query()
                        ->where('externalId', $parentExternalId)
                        ->value('id'),
                    default => null,
                };

                if (! $parentTierId) {
                    continue;
                }

                foreach ($branch['wings'] ?? [] as $sort => $wingTree) {
                    $this->upsertNode($wingTree, (int) $parentTierId, $scope, $sort);
                }
            }

            $this->rebuildUnifiedOrgUnits();
        });
    }

    /**
     * Sync a single unified org unit row to tier tables (Filament create/edit).
     */
    public function syncOrgUnit(HrmsOrgUnit $unit): void
    {
        if (! HrmsOrganogram::usesTierTables()) {
            return;
        }

        DB::transaction(function () use ($unit): void {
            $tierId = $this->upsertTierFromOrgUnit($unit);

            if (! $tierId) {
                return;
            }

            DB::table('hrms_org_unit_tier_map')->updateOrInsert(
                ['orgUnitId' => $unit->id],
                [
                    'level' => $unit->level,
                    'tierId' => $tierId,
                    'createdAt' => now(),
                ],
            );
        });
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function upsertNode(array $node, ?int $parentTierId, ?string $parentScope, int $sort = 0): void
    {
        $level = (string) ($node['level'] ?? '');

        $payload = [
            'code' => $node['code'],
            'name' => $node['name'],
            'sortOrder' => $sort,
            'isFixed' => HrmsOrganogram::isFixedLevel($level),
            'status' => 'active',
        ];

        $officeScope = $node['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query()->updateOrCreate(
                ['externalId' => $node['id']],
                $payload,
            ),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()->updateOrCreate(
                ['externalId' => $node['id']],
                [...$payload, 'headId' => $parentTierId],
            ),
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrgSubOffice::query()->updateOrCreate(
                ['externalId' => $node['id']],
                [...$payload, 'regionalOfficeId' => $parentTierId],
            ),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->updateOrCreate(
                ['externalId' => $node['id']],
                [
                    ...$payload,
                    ...$this->wingParentPayload($officeScope, $parentTierId),
                    'officeScope' => $officeScope,
                ],
            ),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()->updateOrCreate(
                ['externalId' => $node['id']],
                [...$payload, 'wingId' => $parentTierId, 'officeScope' => $officeScope],
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()->updateOrCreate(
                ['externalId' => $node['id']],
                [...$payload, 'sectionId' => $parentTierId, 'officeScope' => $officeScope],
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()->updateOrCreate(
                ['externalId' => $node['id']],
                [...$payload, 'section1Id' => $parentTierId, 'officeScope' => $officeScope],
            ),
            default => null,
        };

        $tierId = $this->tierIdForExternalId($level, (string) $node['id']);

        foreach ($node['children'] ?? [] as $i => $child) {
            $childScope = $child['officeScope'] ?? ($level === HrmsOrganogram::LEVEL_WING ? $officeScope : $parentScope);
            $this->upsertNode($child, $tierId ? (int) $tierId : null, is_string($childScope) ? $childScope : null, $i);
        }
    }

    /**
     * Seed tier tables from nested tree (used by seeder).
     *
     * @param  array<string, mixed>  $tree
     */
    public function seedTree(array $tree): void
    {
        DB::transaction(function () use ($tree): void {
            $this->clearTiers();
            $this->seedNode($tree, null, null);
            $this->rebuildUnifiedOrgUnits();
        });
    }

    public function rebuildUnifiedOrgUnits(): void
    {
        DB::transaction(function (): void {
            DB::table('hrms_org_unit_tier_map')->delete();
            HrmsOrgUnit::query()->delete();

            foreach (HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->get() as $head) {
                $headOrgId = $this->createUnifiedUnit(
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
                $this->mapTier($headOrgId, HrmsOrganogram::LEVEL_HEAD, $head->id);

                foreach ($head->regionalOffices()->orderBy('sortOrder')->orderBy('id')->get() as $ro) {
                    $roOrgId = $this->createUnifiedUnit(
                        HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
                        $ro->externalId,
                        $ro->code,
                        $ro->name,
                        $headOrgId,
                        null,
                        $ro->sortOrder,
                        $ro->isFixed,
                        $ro->status,
                    );
                    $this->mapTier($roOrgId, HrmsOrganogram::LEVEL_REGIONAL_OFFICE, $ro->id);

                    foreach ($ro->subOffices()->orderBy('sortOrder')->orderBy('id')->get() as $so) {
                        $soOrgId = $this->createUnifiedUnit(
                            HrmsOrganogram::LEVEL_SUB_OFFICE,
                            $so->externalId,
                            $so->code,
                            $so->name,
                            $roOrgId,
                            null,
                            $so->sortOrder,
                            $so->isFixed,
                            $so->status,
                        );
                        $this->mapTier($soOrgId, HrmsOrganogram::LEVEL_SUB_OFFICE, $so->id);

                        foreach ($so->wings()->where('officeScope', HrmsOfficeScope::SUB_OFFICE)->orderBy('sortOrder')->orderBy('id')->get() as $wing) {
                            $this->syncWingBranch($wing, $soOrgId);
                        }
                    }

                    foreach ($ro->wings()->where('officeScope', HrmsOfficeScope::REGIONAL_OFFICE)->orderBy('sortOrder')->orderBy('id')->get() as $wing) {
                        $this->syncWingBranch($wing, $roOrgId);
                    }
                }

                foreach ($head->wings()->where('officeScope', HrmsOfficeScope::HEAD_OFFICE)->orderBy('sortOrder')->orderBy('id')->get() as $wing) {
                    $this->syncWingBranch($wing, $headOrgId);
                }
            }
        });
    }

    private function syncWingBranch(HrmsOrgWing $wing, int $parentOrgId): void
    {
        $wingOrgId = $this->createUnifiedUnit(
            HrmsOrganogram::LEVEL_WING,
            $wing->externalId,
            $wing->code,
            $wing->name,
            $parentOrgId,
            $wing->officeScope,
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
                $section->officeScope ?? $wing->officeScope,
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
                    $ss1->officeScope ?? $section->officeScope ?? $wing->officeScope,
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
                        $ss2->officeScope ?? $ss1->officeScope ?? $section->officeScope ?? $wing->officeScope,
                        $ss2->sortOrder,
                        $ss2->isFixed,
                        $ss2->status,
                    );
                    $this->mapTier($ss2OrgId, HrmsOrganogram::LEVEL_SUB_SECTION_2, $ss2->id);
                }
            }
        }
    }

    private function clearTiers(): void
    {
        HrmsOrgSection2::query()->delete();
        HrmsOrgSection1::query()->delete();
        HrmsOrgSection::query()->delete();
        HrmsOrgWing::query()->delete();
        HrmsOrgSubOffice::query()->delete();
        HrmsOrgRegionalOffice::query()->delete();
        HrmsOrgHead::query()->delete();
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function seedNode(array $node, ?int $parentTierId, ?string $parentScope, int $sort = 0): void
    {
        $level = (string) ($node['level'] ?? '');
        $officeScope = $node['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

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
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()->create([
                ...$payload,
                'headId' => $parentTierId,
            ]),
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrgSubOffice::query()->create([
                ...$payload,
                'regionalOfficeId' => $parentTierId,
            ]),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->create([
                ...$payload,
                ...$this->wingParentPayload($officeScope, $parentTierId),
                'officeScope' => $officeScope,
            ]),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()->create([
                ...$payload,
                'wingId' => $parentTierId,
                'officeScope' => $officeScope,
            ]),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()->create([
                ...$payload,
                'sectionId' => $parentTierId,
                'officeScope' => $officeScope,
            ]),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()->create([
                ...$payload,
                'section1Id' => $parentTierId,
                'officeScope' => $officeScope,
            ]),
            default => null,
        };

        $tierId = $this->tierIdForExternalId($level, (string) $node['id']);

        foreach ($node['children'] ?? [] as $i => $child) {
            $childScope = $child['officeScope'] ?? ($level === HrmsOrganogram::LEVEL_WING ? $officeScope : $parentScope);
            $this->seedNode($child, $tierId ? (int) $tierId : null, is_string($childScope) ? $childScope : null, $i);
        }
    }

    private function upsertTierFromOrgUnit(HrmsOrgUnit $unit): ?int
    {
        $parentTierId = $unit->parentId
            ? HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $unit->parentId)
            : null;

        $payload = [
            'externalId' => $unit->externalId,
            'code' => $unit->code,
            'name' => $unit->name,
            'sortOrder' => $unit->sortOrder,
            'isFixed' => (bool) $unit->isFixed,
            'status' => $unit->status,
        ];

        $scope = $unit->officeScope ?? HrmsOfficeScope::HEAD_OFFICE;

        return match ($unit->level) {
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()->updateOrCreate(
                ['externalId' => $unit->externalId],
                [...$payload, 'headId' => $parentTierId ?? HrmsOrganogram::headUnitId()],
            )->id,
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrgSubOffice::query()->updateOrCreate(
                ['externalId' => $unit->externalId],
                [...$payload, 'regionalOfficeId' => $parentTierId],
            )->id,
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->updateOrCreate(
                ['externalId' => $unit->externalId],
                [
                    ...$payload,
                    ...$this->wingParentPayload($scope, $parentTierId),
                    'officeScope' => $scope,
                ],
            )->id,
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()->updateOrCreate(
                ['externalId' => $unit->externalId],
                [...$payload, 'wingId' => $parentTierId, 'officeScope' => $scope],
            )->id,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()->updateOrCreate(
                ['externalId' => $unit->externalId],
                [...$payload, 'sectionId' => $parentTierId, 'officeScope' => $scope],
            )->id,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()->updateOrCreate(
                ['externalId' => $unit->externalId],
                [...$payload, 'section1Id' => $parentTierId, 'officeScope' => $scope],
            )->id,
            default => null,
        };
    }

    /**
     * @return array<string, int|null>
     */
    private function wingParentPayload(string $officeScope, ?int $parentTierId): array
    {
        $hqHeadId = HrmsOrgHead::query()->value('id');
        $hqHeadId = $hqHeadId !== null ? (int) $hqHeadId : null;

        return match ($officeScope) {
            HrmsOfficeScope::HEAD_OFFICE => [
                'headId' => $parentTierId ?? $hqHeadId,
                'regionalOfficeId' => null,
                'subOfficeId' => null,
            ],
            HrmsOfficeScope::REGIONAL_OFFICE => [
                'headId' => $hqHeadId,
                'regionalOfficeId' => $parentTierId,
                'subOfficeId' => null,
            ],
            HrmsOfficeScope::SUB_OFFICE => [
                'headId' => $hqHeadId,
                'regionalOfficeId' => null,
                'subOfficeId' => $parentTierId,
            ],
            default => [
                'headId' => $parentTierId ?? $hqHeadId,
                'regionalOfficeId' => null,
                'subOfficeId' => null,
            ],
        };
    }

    private function tierIdForExternalId(string $level, string $externalId): ?int
    {
        $id = match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query()->where('externalId', $externalId)->value('id'),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()->where('externalId', $externalId)->value('id'),
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrgSubOffice::query()->where('externalId', $externalId)->value('id'),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()->where('externalId', $externalId)->value('id'),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()->where('externalId', $externalId)->value('id'),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()->where('externalId', $externalId)->value('id'),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()->where('externalId', $externalId)->value('id'),
            default => null,
        };

        return $id !== null ? (int) $id : null;
    }

    private function createUnifiedUnit(
        string $level,
        string $externalId,
        string $code,
        string $name,
        ?int $parentId,
        ?string $officeScope,
        int $sortOrder,
        bool $isFixed,
        string $status,
    ): int {
        $unit = HrmsOrgUnit::query()->updateOrCreate(
            ['externalId' => $externalId],
            [
                'level' => $level,
                'code' => $code,
                'name' => $name,
                'parentId' => $parentId,
                'officeScope' => $officeScope,
                'sortOrder' => $sortOrder,
                'isFixed' => $isFixed,
                'status' => $status,
            ],
        );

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
