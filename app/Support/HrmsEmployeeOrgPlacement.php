<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgDirector;
use App\Models\HrmsOrgDeputyDirector;
use App\Models\HrmsOrgAssistantDirector;
use App\Models\HrmsOrgSubOffice;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use Illuminate\Support\Collection;

final class HrmsEmployeeOrgPlacement
{
    /** @var array<string, string> */
    public const FIELD_BY_LEVEL = [
        HrmsOrganogram::LEVEL_HEAD => 'orgHeadId',
        HrmsOrganogram::LEVEL_REGIONAL_OFFICE => 'orgRegionalOfficeId',
        HrmsOrganogram::LEVEL_SUB_OFFICE => 'orgSubOfficeId',
        HrmsOrganogram::LEVEL_WING => 'orgWingId',
        HrmsOrganogram::LEVEL_SECTION => 'directorId',
        HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'deputyDirectorId',
        HrmsOrganogram::LEVEL_SUB_SECTION_2 => 'assistantDirectorId',
    ];

    /** @var list<string> */
    public const LEVEL_ORDER = [
        HrmsOrganogram::LEVEL_HEAD,
        HrmsOrganogram::LEVEL_REGIONAL_OFFICE,
        HrmsOrganogram::LEVEL_SUB_OFFICE,
        HrmsOrganogram::LEVEL_WING,
        HrmsOrganogram::LEVEL_SECTION,
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ];

    /**
     * @return array<int, string>
     */
    public static function optionsForLevel(
        string $level,
        ?int $parentId,
        ?string $roleCode = null,
        ?string $officeScope = null,
    ): array {
        // SUB_OFFICE may be loaded flat (Org-style single picker) with no parent RO.
        if ($level !== HrmsOrganogram::LEVEL_HEAD
            && $level !== HrmsOrganogram::LEVEL_REGIONAL_OFFICE
            && $level !== HrmsOrganogram::LEVEL_SUB_OFFICE
            && ! $parentId) {
            return [];
        }

        if ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            $parentId = $parentId ?? HrmsOrganogram::headUnitId();
        }

        if (HrmsOrganogram::usesTierTables()) {
            return self::tierOptionsForLevel($level, $parentId, $roleCode, $officeScope);
        }

        $query = HrmsOrgUnit::query()
            ->active()
            ->where('level', $level)
            ->orderBy('sortOrder')
            ->orderBy('name');

        if ($level === HrmsOrganogram::LEVEL_HEAD) {
            return $query->pluck('name', 'id')->all();
        }

        if ($level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            return $query
                ->where('parentId', HrmsOrganogram::headUnit()?->id)
                ->get(['id', 'name'])
                ->mapWithKeys(fn (HrmsOrgUnit $unit): array => [
                    $unit->id => HrmsOfficeScope::formatOfficeBranchLabel((string) $unit->name, 'RO'),
                ])
                ->all();
        }

        if (filled($officeScope) && HrmsOrganogram::usesOfficeScope($level)) {
            HrmsOfficeScope::constrainQueryToType($query, $officeScope);
        }

        $filterRole = HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $roleCode);

        if ($level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            if (! $parentId) {
                // Flat Org-style list across all regional offices.
                return HrmsOrgUnit::query()
                    ->active()
                    ->where('level', HrmsOrganogram::LEVEL_SUB_OFFICE)
                    ->with(['parent:id,name'])
                    ->orderBy('sortOrder')
                    ->orderBy('name')
                    ->get(['id', 'name', 'parentId'])
                    ->mapWithKeys(function (HrmsOrgUnit $unit): array {
                        $soName = (string) $unit->name;
                        $roName = (string) ($unit->parent?->name ?? '');
                        $label = $roName !== ''
                            ? HrmsOfficeScope::formatRegionalSubOfficeOptionLabel($roName, $soName)
                            : HrmsOfficeScope::formatOfficeBranchLabel($soName, 'SO');

                        return [$unit->id => $label];
                    })
                    ->all();
            }

            $regionalName = (string) (HrmsOrgUnit::query()->whereKey($parentId)->value('name') ?? '');

            return $query
                ->where('parentId', $parentId)
                ->get(['id', 'name', 'parentId'])
                ->mapWithKeys(function (HrmsOrgUnit $unit) use ($regionalName): array {
                    $soName = (string) $unit->name;
                    $label = $regionalName !== ''
                        ? HrmsOfficeScope::formatRegionalSubOfficeOptionLabel($regionalName, $soName)
                        : HrmsOfficeScope::formatOfficeBranchLabel($soName, 'SO');

                    return [$unit->id => $label];
                })
                ->all();
        }

        return $query
            ->where('parentId', $parentId)
            ->get()
            ->filter(fn (HrmsOrgUnit $unit): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRole($unit, $filterRole))
            ->mapWithKeys(fn (HrmsOrgUnit $unit): array => [
                $unit->id => self::formatOptionLabel($unit),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function tierOptionsForLevel(
        string $level,
        ?int $parentId,
        ?string $roleCode,
        ?string $officeScope,
    ): array {
        $filterRole = HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $roleCode);
        $scope = HrmsOfficeScope::organogramScope($officeScope);

        return match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::selectOptions(),
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrgRegionalOffice::query()
                ->active()
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->mapWithKeys(fn (HrmsOrgRegionalOffice $row): array => [
                    $row->id => HrmsOfficeScope::formatOfficeBranchLabel((string) $row->name, 'RO'),
                ])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_OFFICE => $parentId
                ? self::subOfficeOptionsForRegional($parentId)
                : self::subOfficeBranchOptions(),
            HrmsOrganogram::LEVEL_WING => self::wingTierOptions($parentId, $scope, $filterRole),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgDirector::query()
                ->active()
                ->where('wingId', $parentId)
                ->when(filled($officeScope), fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $scope))
                ->with(['wing', 'department:id,name'])
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'wingId', 'status', 'officeId'])
                ->filter(fn (HrmsOrgDirector $u): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier($u, $filterRole))
                ->mapWithKeys(fn (HrmsOrgDirector $u): array => [$u->id => $u->name])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgDeputyDirector::query()
                ->active()
                ->where('directorId', $parentId)
                ->when(filled($officeScope), fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $scope))
                ->with(['director', 'department:id,name'])
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'directorId', 'status', 'officeId'])
                ->filter(fn (HrmsOrgDeputyDirector $u): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier($u, $filterRole))
                ->mapWithKeys(fn (HrmsOrgDeputyDirector $u): array => [$u->id => $u->name])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgAssistantDirector::query()
                ->active()
                ->where('deputyDirectorId', $parentId)
                ->when(filled($officeScope), fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $scope))
                ->with(['deputyDirector', 'department:id,name'])
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['id', 'departmentId', 'sortOrder', 'deputyDirectorId', 'status', 'officeId'])
                ->filter(fn (HrmsOrgAssistantDirector $u): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier($u, $filterRole))
                ->mapWithKeys(fn (HrmsOrgAssistantDirector $u): array => [$u->id => $u->name])
                ->all(),
            default => [],
        };
    }

    /**
     * @return array<int, string>
     */
    private static function wingTierOptions(?int $parentId, string $scope, ?string $filterRole): array
    {
        if (! $parentId) {
            return [];
        }

        // Wings resolve display name via department — must eager-load or each option hits N+1.
        $query = HrmsOrgWing::query()
            ->active()
            ->with('department:id,name')
            ->orderBy('sortOrder')
            ->orderBy('id');

        $query = match ($scope) {
            HrmsOfficeScope::REGIONAL_OFFICE => $query->where(function ($q) use ($parentId): void {
                $subOfficeIds = HrmsOrgSubOffice::query()
                    ->where('regionalOfficeId', $parentId)
                    ->pluck('id');

                $q->where(function ($q2) use ($parentId): void {
                    HrmsOfficeScope::constrainQueryToType($q2, HrmsOfficeScope::REGIONAL_OFFICE);
                    $q2->where('regionalOfficeId', $parentId);
                });

                if ($subOfficeIds->isNotEmpty()) {
                    $q->orWhere(function ($q2) use ($subOfficeIds): void {
                        HrmsOfficeScope::constrainQueryToType($q2, HrmsOfficeScope::SUB_OFFICE);
                        $q2->whereIn('subOfficeId', $subOfficeIds);
                    });
                }
            }),
            HrmsOfficeScope::SUB_OFFICE => tap(
                $query->where('subOfficeId', $parentId),
                fn ($q) => HrmsOfficeScope::constrainQueryToType($q, HrmsOfficeScope::SUB_OFFICE)
            ),
            default => tap(
                $query->where('headId', $parentId),
                fn ($q) => HrmsOfficeScope::constrainQueryToType($q, $scope)
            ),
        };

        return $query
            ->get()
            ->filter(fn (HrmsOrgWing $u): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier($u, $filterRole))
            ->mapWithKeys(fn (HrmsOrgWing $u): array => [$u->id => self::formatWingLabel($u)])
            ->all();
    }

    public static function formatWingLabel(HrmsOrgWing $wing): string
    {
        return (string) ($wing->name ?: '—');
    }

    public static function formatOptionLabel(HrmsOrgUnit $unit): string
    {
        return $unit->name;
    }

    /**
     * Flat Sub Office picker (Org-style): one dropdown, all SOs.
     * Format: "RO (Karachi) — SO (Larkana)". Keys are hrms_org_sub_offices.id.
     *
     * @return array<int, string>
     */
    public static function subOfficeBranchOptions(): array
    {
        $options = [];

        $regionals = HrmsOrgRegionalOffice::query()
            ->active()
            ->with(['subOffices' => fn ($q) => $q->active()->orderBy('sortOrder')->orderBy('name')])
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get(['id', 'name', 'sortOrder', 'status']);

        foreach ($regionals as $ro) {
            $roName = (string) $ro->name;

            foreach ($ro->subOffices as $so) {
                $options[(int) $so->id] = HrmsOfficeScope::formatRegionalSubOfficeOptionLabel(
                    $roName,
                    (string) $so->name,
                );
            }
        }

        return $options;
    }

    /**
     * Sub offices under one Regional Office (legacy cascade). Same combined label format.
     *
     * @return array<int, string>
     */
    public static function subOfficeOptionsForRegional(int $regionalOfficeId): array
    {
        return HrmsOrgSubOffice::query()
            ->active()
            ->where('regionalOfficeId', $regionalOfficeId)
            ->with(['regionalOffice:id,name'])
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get(['id', 'name', 'regionalOfficeId'])
            ->mapWithKeys(function (HrmsOrgSubOffice $row): array {
                $soName = (string) $row->name;
                $roName = (string) ($row->regionalOffice?->name ?? '');

                $label = $roName !== ''
                    ? HrmsOfficeScope::formatRegionalSubOfficeOptionLabel($roName, $soName)
                    : HrmsOfficeScope::formatOfficeBranchLabel($soName, 'SO');

                return [(int) $row->id => $label];
            })
            ->all();
    }

    public static function regionalOfficeIdForSubOffice(?int $subOfficeId): ?int
    {
        if (! $subOfficeId) {
            return null;
        }

        $regionalOfficeId = HrmsOrgSubOffice::query()
            ->whereKey($subOfficeId)
            ->value('regionalOfficeId');

        return $regionalOfficeId !== null ? (int) $regionalOfficeId : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeForSave(array $data): array
    {
        $headId = HrmsOrganogram::headUnitId();
        $roleCode = $data['roleLevelCode'] ?? null;
        $officeScope = $data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if ($officeScope === HrmsOfficeScope::HEAD_OFFICE || HrmsOfficeScope::isAdminPool(is_string($officeScope) ? $officeScope : null)) {
            $data['orgRegionalOfficeId'] = null;
            $data['orgSubOfficeId'] = null;
        }

        // Org-style Sub Office picker stores only SO — derive parent RO before hierarchy clears.
        if (
            $officeScope === HrmsOfficeScope::SUB_OFFICE
            && filled($data['orgSubOfficeId'] ?? null)
        ) {
            $derivedRo = self::regionalOfficeIdForSubOffice((int) $data['orgSubOfficeId']);
            if ($derivedRo) {
                $data['orgRegionalOfficeId'] = $derivedRo;
            }
        }

        if ($officeScope === HrmsOfficeScope::REGIONAL_OFFICE) {
            $data['orgSubOfficeId'] = null;
        }

        if ($headId && (filled($data['orgWingId'] ?? null) || HrmsNavttcRoleLevels::isHqHierarchy($roleCode))) {
            $data['orgHeadId'] = $headId;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN) {
            $data['orgWingId'] = null;
            $data['directorId'] = null;
            $data['deputyDirectorId'] = null;
            $data['assistantDirectorId'] = null;
            $data['orgRegionalOfficeId'] = null;
            $data['orgSubOfficeId'] = null;
        } elseif (
            filled($roleCode)
            && $roleCode !== HrmsNavttcRoleLevels::ROLE_EMPLOYEE
            && isset(HrmsEmployeeRoleOrgPlacement::TARGET_LEVEL[$roleCode])
        ) {
            // ROLE_EMPLOYEE is reporting-under placement: keep the deepest seat FK selected.
            $targetLevel = HrmsEmployeeRoleOrgPlacement::TARGET_LEVEL[$roleCode];
            $clear = false;
            foreach (self::LEVEL_ORDER as $level) {
                if ($clear) {
                    $data[self::FIELD_BY_LEVEL[$level]] = null;
                }
                if ($level === $targetLevel) {
                    $clear = true;
                }
            }
        }

        foreach (self::LEVEL_ORDER as $level) {
            $field = self::FIELD_BY_LEVEL[$level];
            $parentLevel = HrmsOrganogram::parentLevelFor($level);
            if (! $parentLevel) {
                continue;
            }
            $parentField = self::FIELD_BY_LEVEL[$parentLevel] ?? null;
            if ($parentField && blank($data[$parentField] ?? null)) {
                self::clearFromLevel($data, $level);
            }
        }

        return HrmsOrganogramTierBridge::enrichPlacementFromTierIds($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function clearFromLevel(array &$data, string $fromLevel): void
    {
        $start = false;
        foreach (self::LEVEL_ORDER as $level) {
            if ($level === $fromLevel) {
                $start = true;
            }
            if ($start) {
                $data[self::FIELD_BY_LEVEL[$level]] = null;
            }
        }
    }

    /**
     * Clear NAVTTC name keys and reporting manager when office scope changes.
     *
     * @param  callable(string, mixed): void  $set
     */
    public static function clearHierarchySelections(callable $set): void
    {
        $set('navttcWing', null);
        $set('navttcDirector', null);
        $set('navttcDd', null);
        $set('navttcAdPost', null);
        $set('designationPick', null);
        $set('reportingManagerLabel', null);
        $set('reportingManager', null);
    }

    /**
     * @param  callable(string, mixed): void  $set
     */
    public static function clearDescendants(callable $set, string $fromLevel): void
    {
        $start = false;
        foreach (self::LEVEL_ORDER as $level) {
            if ($level === $fromLevel) {
                $start = true;

                continue;
            }
            if ($start) {
                $set(self::FIELD_BY_LEVEL[$level], null);
            }
        }
    }

    public static function formatPlacementPath(
        ?int $headId,
        ?int $regionalOfficeId,
        ?int $subOfficeId,
        ?int $wingId,
        ?int $sectionId,
        ?int $ss1Id,
        ?int $ss2Id,
    ): string {
        if (HrmsOrganogram::usesTierTables()) {
            $regionalName = $regionalOfficeId
                ? HrmsOrgRegionalOffice::query()->whereKey($regionalOfficeId)->value('name')
                : null;
            $subOfficeName = $subOfficeId
                ? HrmsOrgSubOffice::query()->whereKey($subOfficeId)->value('name')
                : null;

            $parts = array_filter([
                $headId ? HrmsOrgHead::query()->with('department:id,name')->whereKey($headId)->first()?->name : null,
                filled($regionalName)
                    ? HrmsOfficeScope::formatOfficeBranchLabel((string) $regionalName, 'RO')
                    : null,
                filled($subOfficeName)
                    ? HrmsOfficeScope::formatOfficeBranchLabel((string) $subOfficeName, 'SO')
                    : null,
                $wingId ? HrmsOrgWing::query()->with('department:id,name')->whereKey($wingId)->first()?->name : null,
                $sectionId ? HrmsOrgDirector::query()->with('department:id,name')->whereKey($sectionId)->first()?->name : null,
                $ss1Id ? HrmsOrgDeputyDirector::query()->with('department:id,name')->whereKey($ss1Id)->first()?->name : null,
                $ss2Id ? HrmsOrgAssistantDirector::query()->with('department:id,name')->whereKey($ss2Id)->first()?->name : null,
            ]);

            return implode(' › ', $parts);
        }

        $ids = array_filter([$headId, $regionalOfficeId, $subOfficeId, $wingId, $sectionId, $ss1Id, $ss2Id]);
        if ($ids === []) {
            return '';
        }

        /** @var Collection<int, HrmsOrgUnit> $units */
        $units = HrmsOrgUnit::query()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $parts = [];
        foreach ([
            [$headId, HrmsOrganogram::LEVEL_HEAD],
            [$regionalOfficeId, HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
            [$subOfficeId, HrmsOrganogram::LEVEL_SUB_OFFICE],
            [$wingId, HrmsOrganogram::LEVEL_WING],
            [$sectionId, HrmsOrganogram::LEVEL_SECTION],
            [$ss1Id, HrmsOrganogram::LEVEL_SUB_SECTION_1],
            [$ss2Id, HrmsOrganogram::LEVEL_SUB_SECTION_2],
        ] as [$id, $level]) {
            if (! $id || ! $units->has($id)) {
                continue;
            }

            $raw = (string) $units->get($id)->name;
            $parts[] = match ($level) {
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOfficeScope::formatOfficeBranchLabel($raw, 'RO'),
                HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOfficeScope::formatOfficeBranchLabel($raw, 'SO'),
                default => $raw,
            };
        }

        return implode(' › ', $parts);
    }
}
