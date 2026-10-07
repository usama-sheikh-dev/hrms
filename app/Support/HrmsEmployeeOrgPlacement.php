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
        HrmsOrganogram::LEVEL_SECTION => 'orgSectionId',
        HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'orgSubSection1Id',
        HrmsOrganogram::LEVEL_SUB_SECTION_2 => 'orgSubSection2Id',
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
        if ($level !== HrmsOrganogram::LEVEL_HEAD
            && $level !== HrmsOrganogram::LEVEL_REGIONAL_OFFICE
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
            return $query->where('parentId', HrmsOrganogram::headUnit()?->id)->pluck('name', 'id')->all();
        }

        if (filled($officeScope) && HrmsOrganogram::usesOfficeScope($level)) {
            HrmsOfficeScope::constrainQueryToType($query, $officeScope);
        }

        $filterRole = HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $roleCode);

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
                ->pluck('name', 'id')
                ->all(),
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrgSubOffice::query()
                ->active()
                ->where('regionalOfficeId', $parentId)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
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

        if ($headId && (filled($data['orgWingId'] ?? null) || HrmsNavttcRoleLevels::isHqHierarchy($roleCode))) {
            $data['orgHeadId'] = $headId;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN) {
            $data['orgWingId'] = null;
            $data['orgSectionId'] = null;
            $data['orgSubSection1Id'] = null;
            $data['orgSubSection2Id'] = null;
            $data['orgRegionalOfficeId'] = null;
            $data['orgSubOfficeId'] = null;
        } elseif (filled($roleCode) && isset(HrmsEmployeeRoleOrgPlacement::TARGET_LEVEL[$roleCode])) {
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
            $parts = array_filter([
                $headId ? HrmsOrgHead::query()->with('department:id,name')->whereKey($headId)->first()?->name : null,
                $regionalOfficeId ? HrmsOrgRegionalOffice::query()->whereKey($regionalOfficeId)->value('name') : null,
                $subOfficeId ? HrmsOrgSubOffice::query()->whereKey($subOfficeId)->value('name') : null,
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
        foreach ([$headId, $regionalOfficeId, $subOfficeId, $wingId, $sectionId, $ss1Id, $ss2Id] as $id) {
            if (! $id || ! $units->has($id)) {
                continue;
            }
            $parts[] = $units->get($id)->name;
        }

        return implode(' › ', $parts);
    }
}
