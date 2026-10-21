<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgWing;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use Illuminate\Support\Facades\DB;

final class HrmsOrganogramTierSync
{
    /**
     * In-run seed key → tier id map.
     *
     * @var array<string, int>
     */
    private array $seedTierByKey = [];

    /**
     * Upsert tier tree from seed data without deleting existing tier rows (safe for live DB).
     *
     * @param  array<string, mixed>  $tree
     */
    public function upsertTree(array $tree): void
    {
        DB::transaction(function () use ($tree): void {
            $this->seedTierByKey = [];
            $this->upsertNode($tree, null, null);
            $this->seedTierByKey = [];
        });
    }

    /**
     * @param  list<array<string, mixed>>  $offices
     */
    public function upsertRegionalOffices(array $offices): void
    {
        DB::transaction(function () use ($offices): void {
            foreach ($offices as $sort => $office) {
                $name = trim((string) ($office['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $ro = HrmsOrgRegionalOffice::query()->updateOrCreate(
                    ['name' => $name],
                    [
                        'sortOrder' => $sort,
                        'isFixed' => false,
                        'status' => 'active',
                    ],
                );

                $sub = $office['subOffice'] ?? null;
                if (is_array($sub)) {
                    $subName = trim((string) ($sub['name'] ?? ''));
                    if ($subName !== '') {
                        HrmsOrgSubOffice::query()->updateOrCreate(
                            [
                                'regionalOfficeId' => $ro->id,
                                'name' => $subName,
                            ],
                            [
                                'sortOrder' => 0,
                                'isFixed' => false,
                                'status' => 'active',
                            ],
                        );
                    }
                }
            }
        });
    }

    /**
     * Upsert regional / sub office wing trees (does not modify HQ head_office wings).
     *
     * @param  list<array{parentExternalId?: string, parentName?: string, officeScope: string, wings: list<array<string, mixed>>}>  $branches
     */
    public function upsertRegionalBranches(array $branches): void
    {
        DB::transaction(function () use ($branches): void {
            foreach ($branches as $branch) {
                $scope = (string) $branch['officeScope'];
                $parentName = trim((string) ($branch['parentName'] ?? ''));
                $parentExternalId = (string) ($branch['parentExternalId'] ?? '');

                $parentTierId = match ($scope) {
                    HrmsOfficeScope::REGIONAL_OFFICE => $this->resolveRegionalOfficeId($parentName, $parentExternalId),
                    HrmsOfficeScope::SUB_OFFICE => $this->resolveSubOfficeId($parentName, $parentExternalId),
                    default => null,
                };

                if (! $parentTierId) {
                    continue;
                }

                foreach ($branch['wings'] ?? [] as $sort => $wingTree) {
                    $this->upsertNode($wingTree, (int) $parentTierId, $scope, $sort);
                }
            }
        });
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function upsertNode(array $node, ?int $parentTierId, ?string $parentScope, int $sort = 0): void
    {
        $level = (string) ($node['level'] ?? '');
        $officeScope = $node['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        $tierId = match ($level) {
            HrmsOrganogram::LEVEL_HEAD => $this->upsertHeadFromSeedNode($node, $sort),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => (int) HrmsOrgRegionalOffice::query()->updateOrCreate(
                ['name' => $node['name']],
                [
                    'sortOrder' => $sort,
                    'isFixed' => false,
                    'status' => 'active',
                ],
            )->id,
            HrmsOrganogram::LEVEL_SUB_OFFICE => (int) HrmsOrgSubOffice::query()->updateOrCreate(
                [
                    'regionalOfficeId' => $parentTierId,
                    'name' => $node['name'],
                ],
                [
                    'sortOrder' => $sort,
                    'isFixed' => false,
                    'status' => 'active',
                ],
            )->id,
            HrmsOrganogram::LEVEL_WING => $this->upsertWingFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            HrmsOrganogram::LEVEL_SECTION => $this->upsertDirectorFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $this->upsertDeputyDirectorFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $this->upsertAssistantDirectorFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            default => $this->tierIdForNode($level, (string) ($node['id'] ?? ''), (string) ($node['name'] ?? ''), $parentTierId),
        };

        if ($tierId) {
            $this->rememberSeedTier($level, (string) ($node['id'] ?? ''), (int) $tierId);
        }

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
            $this->seedTierByKey = [];
            $this->clearTiers();
            $this->seedNode($tree, null, null);
            $this->seedTierByKey = [];
        });
    }

    /**
     * Upsert missing organogram tier nodes from the seed tree without wiping existing tiers.
     *
     * @param  array<string, mixed>  $tree
     * @return int Number of newly created tier rows
     */
    public function seedMissingFromTree(array $tree): int
    {
        $created = 0;

        DB::transaction(function () use ($tree, &$created): void {
            $this->seedTierByKey = [];
            $this->seedNode($tree, null, null, 0, $created);
            $this->seedTierByKey = [];
        });

        return $created;
    }

    private function clearTiers(): void
    {
        HrmsOrgAssistantDirector::query()->delete();
        HrmsOrgDeputyDirector::query()->delete();
        HrmsOrgDirector::query()->delete();
        HrmsOrgWing::query()->delete();
        HrmsOrgSubOffice::query()->delete();
        HrmsOrgRegionalOffice::query()->delete();
        HrmsOrgHead::query()->delete();
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function seedNode(array $node, ?int $parentTierId, ?string $parentScope, int $sort = 0, ?int &$createdCount = null): void
    {
        $level = (string) ($node['level'] ?? '');
        $officeScope = $node['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
        $seedKey = (string) ($node['id'] ?? '');

        $existingId = $this->tierIdForNode($level, $seedKey, (string) ($node['name'] ?? ''), $parentTierId);

        $tierId = match ($level) {
            HrmsOrganogram::LEVEL_HEAD => $this->upsertHeadFromSeedNode($node, $sort),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => $existingId ?: (int) HrmsOrgRegionalOffice::query()->create([
                'name' => $node['name'],
                'sortOrder' => $sort,
                'isFixed' => false,
                'status' => 'active',
            ])->id,
            HrmsOrganogram::LEVEL_SUB_OFFICE => $existingId ?: (int) HrmsOrgSubOffice::query()->create([
                'regionalOfficeId' => $parentTierId,
                'name' => $node['name'],
                'sortOrder' => $sort,
                'isFixed' => false,
                'status' => 'active',
            ])->id,
            HrmsOrganogram::LEVEL_WING => $this->upsertWingFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            HrmsOrganogram::LEVEL_SECTION => $this->upsertDirectorFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $this->upsertDeputyDirectorFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $this->upsertAssistantDirectorFromSeedNode(
                $node,
                $parentTierId,
                is_string($officeScope) ? $officeScope : HrmsOfficeScope::HEAD_OFFICE,
                $sort,
            ),
            default => $existingId,
        };

        if ($tierId) {
            $this->rememberSeedTier($level, $seedKey, (int) $tierId);
        }

        if ($createdCount !== null && $existingId === null && $tierId && $level !== '') {
            $createdCount++;
        }

        foreach ($node['children'] ?? [] as $i => $child) {
            $childScope = $child['officeScope'] ?? ($level === HrmsOrganogram::LEVEL_WING ? $officeScope : $parentScope);
            $this->seedNode($child, $tierId ? (int) $tierId : null, is_string($childScope) ? $childScope : null, $i, $createdCount);
        }
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function upsertHeadFromSeedNode(array $node, int $sort): int
    {
        $label = trim((string) ($node['name'] ?? ''));
        $departmentId = filled($label)
            ? \App\Models\HrmsOrgDepartment::query()->where('name', $label)->value('id')
            : null;

        // Seed trees may still use legacy labels (e.g. Executive Director) — map to ED when present.
        if (! $departmentId && filled($label) && str_contains(mb_strtolower($label), 'executive director')) {
            $departmentId = \App\Models\HrmsOrgDepartment::query()->where('name', 'ED')->value('id');
        }

        if (! $departmentId) {
            $departmentId = \App\Models\HrmsOrgDepartment::query()->where('name', 'ED')->value('id');
        }

        $designationId = $this->resolveRegularDesignationIdForOrgType(\App\Models\HrmsOrgType::NAME_HEAD);

        $attributes = [
            'sortOrder' => $sort,
            'isFixed' => HrmsOrganogram::isFixedLevel(HrmsOrganogram::LEVEL_HEAD),
            'status' => 'active',
            'departmentId' => $departmentId ? (int) $departmentId : null,
            'designationId' => $designationId,
        ];

        if ($departmentId) {
            $head = HrmsOrgHead::query()->updateOrCreate(
                ['departmentId' => (int) $departmentId],
                $attributes,
            );

            return (int) $head->id;
        }

        $existing = HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->first();
        if ($existing) {
            $existing->update($attributes);

            return (int) $existing->id;
        }

        return (int) HrmsOrgHead::query()->create($attributes)->id;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function upsertWingFromSeedNode(array $node, ?int $parentTierId, string $officeScope, int $sort): int
    {
        $label = trim((string) ($node['name'] ?? ''));
        $externalId = (string) ($node['id'] ?? '');
        $departmentId = $this->resolveWingDepartmentIdFromLabel($label)
            ?? \App\Models\HrmsOrgDepartment::query()->where('name', 'DG')->value('id');
        $designationId = $this->resolveWingDesignationId();

        $attributes = HrmsOfficeScope::syncOfficeIdOnPayload([
            'sortOrder' => $sort,
            'isFixed' => in_array($externalId, HrmsOrganogram::CANONICAL_WING_EXTERNAL_IDS, true)
                || in_array($label, HrmsOrganogram::CANONICAL_WING_NAMES, true)
                || HrmsOrganogram::isFixedLevel(HrmsOrganogram::LEVEL_WING),
            'status' => 'active',
            'officeScope' => $officeScope,
            'departmentId' => $departmentId ? (int) $departmentId : null,
            'designationId' => $designationId,
            ...$this->wingParentPayload($officeScope, $parentTierId),
        ]);

        $existingId = $externalId !== ''
            ? $this->resolveWingTierId($externalId)
            : null;

        if ($existingId) {
            HrmsOrgWing::query()->whereKey($existingId)->update($attributes);

            return (int) $existingId;
        }

        return (int) HrmsOrgWing::query()->create($attributes)->id;
    }

    private function resolveWingDepartmentIdFromLabel(string $label): ?int
    {
        if ($label === '') {
            return null;
        }

        $exact = \App\Models\HrmsOrgDepartment::query()->where('name', $label)->value('id');
        if ($exact) {
            return (int) $exact;
        }

        // Seed / legacy wing titles map to DG department.
        $dgId = \App\Models\HrmsOrgDepartment::query()->where('name', 'DG')->value('id');

        return $dgId ? (int) $dgId : null;
    }

    private function resolveWingDesignationId(): ?int
    {
        $orgTypeId = \App\Models\HrmsOrgType::query()
            ->where('name', \App\Models\HrmsOrgType::NAME_DIRECTOR_GENERAL_WING)
            ->value('id');
        $regularTypeId = \App\Support\HrmsEmployeeTypeCatalog::regularTypeId();

        if (! $orgTypeId || ! $regularTypeId) {
            return null;
        }

        $id = \App\Models\HrmsDesignation::query()
            ->active()
            ->where('orgTypeId', $orgTypeId)
            ->where('employeeTypeId', $regularTypeId)
            ->orderBy('id')
            ->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function upsertDirectorFromSeedNode(array $node, ?int $parentTierId, string $officeScope, int $sort): int
    {
        $seedExternalId = (string) ($node['id'] ?? '');
        $departmentId = $this->resolveDirectorDepartmentIdFromLabel(trim((string) ($node['name'] ?? '')));
        $designationId = $this->resolveDirectorDesignationId();

        $attributes = HrmsOfficeScope::syncOfficeIdOnPayload([
            'wingId' => $parentTierId,
            'sortOrder' => $sort,
            'isFixed' => HrmsOrganogram::isFixedLevel(HrmsOrganogram::LEVEL_SECTION),
            'status' => 'active',
            'officeScope' => $officeScope,
            'departmentId' => $departmentId,
            'designationId' => $designationId,
        ]);

        $existingId = $seedExternalId !== ''
            ? $this->resolveDirectorTierId($seedExternalId)
            : null;

        if ($existingId) {
            HrmsOrgDirector::query()->whereKey($existingId)->update($attributes);

            return (int) $existingId;
        }

        return (int) HrmsOrgDirector::query()->create($attributes)->id;
    }

    private function resolveDirectorDepartmentIdFromLabel(string $label): ?int
    {
        if ($label !== '') {
            $exact = \App\Models\HrmsOrgDepartment::query()->where('name', $label)->value('id');
            if ($exact) {
                return (int) $exact;
            }
        }

        $dirId = \App\Models\HrmsOrgDepartment::query()->where('name', 'Dir')->value('id');

        return $dirId ? (int) $dirId : null;
    }

    private function resolveDirectorDesignationId(): ?int
    {
        return $this->resolveRegularDesignationIdForOrgType(\App\Models\HrmsOrgType::NAME_DIRECTOR);
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function upsertDeputyDirectorFromSeedNode(array $node, ?int $parentTierId, string $officeScope, int $sort): int
    {
        $seedExternalId = (string) ($node['id'] ?? '');
        $label = trim((string) ($node['name'] ?? ''));
        $departmentId = filled($label)
            ? \App\Models\HrmsOrgDepartment::query()->where('name', $label)->value('id')
            : null;
        $departmentId = $departmentId
            ?: \App\Models\HrmsOrgDepartment::query()->where('name', 'DD')->value('id');
        $designationId = $this->resolveRegularDesignationIdForOrgType(\App\Models\HrmsOrgType::NAME_DEPUTY_DIRECTOR);

        $attributes = HrmsOfficeScope::syncOfficeIdOnPayload([
            'directorId' => $parentTierId,
            'sortOrder' => $sort,
            'isFixed' => HrmsOrganogram::isFixedLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1),
            'status' => 'active',
            'officeScope' => $officeScope,
            'departmentId' => $departmentId ? (int) $departmentId : null,
            'designationId' => $designationId,
        ]);

        $existingId = $seedExternalId !== ''
            ? $this->resolveDeputyDirectorTierId($seedExternalId)
            : null;

        if ($existingId) {
            HrmsOrgDeputyDirector::query()->whereKey($existingId)->update($attributes);

            return (int) $existingId;
        }

        return (int) HrmsOrgDeputyDirector::query()->create($attributes)->id;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function upsertAssistantDirectorFromSeedNode(array $node, ?int $parentTierId, string $officeScope, int $sort): int
    {
        $seedExternalId = (string) ($node['id'] ?? '');
        $label = trim((string) ($node['name'] ?? ''));
        $departmentId = filled($label)
            ? \App\Models\HrmsOrgDepartment::query()->where('name', $label)->value('id')
            : null;
        $departmentId = $departmentId
            ?: \App\Models\HrmsOrgDepartment::query()->where('name', 'AD')->value('id');
        $designationId = $this->resolveRegularDesignationIdForOrgType(\App\Models\HrmsOrgType::NAME_ASSISTANT_DIRECTOR);

        $attributes = HrmsOfficeScope::syncOfficeIdOnPayload([
            'deputyDirectorId' => $parentTierId,
            'sortOrder' => $sort,
            'isFixed' => HrmsOrganogram::isFixedLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2),
            'status' => 'active',
            'officeScope' => $officeScope,
            'departmentId' => $departmentId ? (int) $departmentId : null,
            'designationId' => $designationId,
        ]);

        $existingId = $seedExternalId !== ''
            ? $this->resolveAssistantDirectorTierId($seedExternalId)
            : null;

        if ($existingId) {
            HrmsOrgAssistantDirector::query()->whereKey($existingId)->update($attributes);

            return (int) $existingId;
        }

        return (int) HrmsOrgAssistantDirector::query()->create($attributes)->id;
    }

    private function resolveRegularDesignationIdForOrgType(string $orgTypeName): ?int
    {
        $orgTypeId = \App\Models\HrmsOrgType::query()
            ->where('name', $orgTypeName)
            ->value('id');
        $regularTypeId = \App\Support\HrmsEmployeeTypeCatalog::regularTypeId();

        if (! $orgTypeId || ! $regularTypeId) {
            return null;
        }

        $id = \App\Models\HrmsDesignation::query()
            ->active()
            ->where('orgTypeId', $orgTypeId)
            ->where('employeeTypeId', $regularTypeId)
            ->orderBy('id')
            ->value('id');

        return $id ? (int) $id : null;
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
        $remembered = $this->seedTierByKey[$level.'|'.$externalId] ?? null;
        if ($remembered) {
            return (int) $remembered;
        }

        $id = match ($level) {
            HrmsOrganogram::LEVEL_HEAD => $this->resolveHeadTierId($externalId),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => $this->parseSyntheticTierId('org-ro-', $externalId)
                ?? $this->resolveRegionalOfficeId('', $externalId),
            HrmsOrganogram::LEVEL_SUB_OFFICE => $this->parseSyntheticTierId('org-so-', $externalId)
                ?? $this->resolveSubOfficeId('', $externalId),
            HrmsOrganogram::LEVEL_WING => $this->resolveWingTierId($externalId),
            HrmsOrganogram::LEVEL_SECTION => $this->resolveDirectorTierId($externalId),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => $this->resolveDeputyDirectorTierId($externalId),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => $this->resolveAssistantDirectorTierId($externalId),
            default => null,
        };

        return $id !== null ? (int) $id : null;
    }

    private function rememberSeedTier(string $level, string $seedKey, int $tierId): void
    {
        if ($level === '' || $seedKey === '' || $tierId <= 0) {
            return;
        }

        $this->seedTierByKey[$level.'|'.$seedKey] = $tierId;
    }

    private function resolveHeadTierId(string $externalId): ?int
    {
        $synthetic = $this->parseSyntheticTierId('org-head-', $externalId);
        if ($synthetic && HrmsOrgHead::query()->whereKey($synthetic)->exists()) {
            return $synthetic;
        }

        // Tree seed still uses legacy key "org-head" for the primary head.
        if ($externalId === '' || $externalId === HrmsOrganogram::DEFAULT_HEAD_EXTERNAL_ID) {
            $id = HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->value('id');

            return $id !== null ? (int) $id : null;
        }

        $id = HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->value('id');

        return $id !== null ? (int) $id : null;
    }

    private function tierIdForNode(string $level, string $externalId, string $name, ?int $parentTierId): ?int
    {
        if ($level === HrmsOrganogram::LEVEL_HEAD) {
            if ($name !== '') {
                $departmentId = \App\Models\HrmsOrgDepartment::query()->where('name', $name)->value('id');
                if ($departmentId) {
                    $byDepartment = HrmsOrgHead::query()->where('departmentId', $departmentId)->value('id');
                    if ($byDepartment !== null) {
                        return (int) $byDepartment;
                    }
                }
            }

            return $this->resolveHeadTierId($externalId);
        }

        if ($level === HrmsOrganogram::LEVEL_WING) {
            return $this->resolveWingTierId($externalId);
        }

        if ($level === HrmsOrganogram::LEVEL_SECTION) {
            return $this->resolveDirectorTierId($externalId);
        }

        if (in_array($level, [HrmsOrganogram::LEVEL_REGIONAL_OFFICE, HrmsOrganogram::LEVEL_SUB_OFFICE], true)) {
            $byName = match ($level) {
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()
                    ->where('name', $name)
                    ->value('id'),
                HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrgSubOffice::query()
                    ->when($parentTierId, fn ($q) => $q->where('regionalOfficeId', $parentTierId))
                    ->where('name', $name)
                    ->value('id'),
                default => null,
            };

            return $byName !== null ? (int) $byName : null;
        }

        return $this->tierIdForExternalId($level, $externalId);
    }

    private function resolveWingTierId(string $externalId): ?int
    {
        $remembered = $this->seedTierByKey[HrmsOrganogram::LEVEL_WING.'|'.$externalId] ?? null;
        if ($remembered) {
            return (int) $remembered;
        }

        $synthetic = $this->parseSyntheticTierId('org-wing-', $externalId);
        if ($synthetic && HrmsOrgWing::query()->whereKey($synthetic)->exists()) {
            return $synthetic;
        }

        return null;
    }

    private function resolveDirectorTierId(string $externalId): ?int
    {
        $remembered = $this->seedTierByKey[HrmsOrganogram::LEVEL_SECTION.'|'.$externalId] ?? null;
        if ($remembered) {
            return (int) $remembered;
        }

        $synthetic = $this->parseSyntheticTierId('org-dir-', $externalId);
        if ($synthetic && HrmsOrgDirector::query()->whereKey($synthetic)->exists()) {
            return $synthetic;
        }

        return null;
    }

    private function resolveDeputyDirectorTierId(string $externalId): ?int
    {
        $remembered = $this->seedTierByKey[HrmsOrganogram::LEVEL_SUB_SECTION_1.'|'.$externalId] ?? null;
        if ($remembered) {
            return (int) $remembered;
        }

        $synthetic = $this->parseSyntheticTierId('org-dd-', $externalId);
        if ($synthetic && HrmsOrgDeputyDirector::query()->whereKey($synthetic)->exists()) {
            return $synthetic;
        }

        return null;
    }

    private function resolveAssistantDirectorTierId(string $externalId): ?int
    {
        $remembered = $this->seedTierByKey[HrmsOrganogram::LEVEL_SUB_SECTION_2.'|'.$externalId] ?? null;
        if ($remembered) {
            return (int) $remembered;
        }

        $synthetic = $this->parseSyntheticTierId('org-ad-', $externalId);
        if ($synthetic && HrmsOrgAssistantDirector::query()->whereKey($synthetic)->exists()) {
            return $synthetic;
        }

        return null;
    }

    private function parseSyntheticTierId(string $prefix, string $externalId): ?int
    {
        if (! str_starts_with($externalId, $prefix)) {
            return null;
        }

        $suffix = substr($externalId, strlen($prefix));
        if ($suffix === '' || ! ctype_digit($suffix)) {
            return null;
        }

        return (int) $suffix;
    }

    private function resolveRegionalOfficeId(string $name, string $legacyExternalId = ''): ?int
    {
        if ($name !== '') {
            $id = HrmsOrgRegionalOffice::query()->where('name', $name)->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        $mappedName = $this->legacyRegionalName($legacyExternalId);
        if ($mappedName !== null) {
            $id = HrmsOrgRegionalOffice::query()->where('name', $mappedName)->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        $synthetic = $this->parseSyntheticTierId('org-ro-', $legacyExternalId);
        if ($synthetic && HrmsOrgRegionalOffice::query()->whereKey($synthetic)->exists()) {
            return $synthetic;
        }

        return null;
    }

    private function resolveSubOfficeId(string $name, string $legacyExternalId = ''): ?int
    {
        if ($name !== '') {
            $id = HrmsOrgSubOffice::query()->where('name', $name)->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        $mappedName = $this->legacySubOfficeName($legacyExternalId);
        if ($mappedName !== null) {
            $id = HrmsOrgSubOffice::query()->where('name', $mappedName)->value('id');
            if ($id) {
                return (int) $id;
            }
        }

        $synthetic = $this->parseSyntheticTierId('org-so-', $legacyExternalId);
        if ($synthetic && HrmsOrgSubOffice::query()->whereKey($synthetic)->exists()) {
            return $synthetic;
        }

        return null;
    }

    private function legacyRegionalName(string $externalId): ?string
    {
        return match ($externalId) {
            'org-ro-ict' => 'RO (ICT)',
            'org-ro-karachi' => 'RO (Karachi)',
            'org-ro-lahore' => 'RO (Lahore)',
            'org-ro-peshawar' => 'RO (Peshawar)',
            'org-ro-quetta' => 'RO (Quetta)',
            default => null,
        };
    }

    private function legacySubOfficeName(string $externalId): ?string
    {
        return match ($externalId) {
            'org-so-gb-ajk' => 'SO (GB & AJK)',
            'org-so-larkana' => 'SO (Larkana)',
            'org-so-multan' => 'SO (Multan)',
            'org-so-fata' => 'SO (FATA)',
            'org-so-gawadar' => 'SO (Gawadar)',
            default => null,
        };
    }

}
