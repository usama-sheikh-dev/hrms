<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use Illuminate\Support\Collection;

final class HrmsEmployeeOrgPlacement
{
    /** @var array<string, string> */
    public const FIELD_BY_LEVEL = [
        HrmsOrganogram::LEVEL_HEAD => 'orgHeadId',
        HrmsOrganogram::LEVEL_WING => 'orgWingId',
        HrmsOrganogram::LEVEL_SECTION => 'orgSectionId',
        HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'orgSubSection1Id',
        HrmsOrganogram::LEVEL_SUB_SECTION_2 => 'orgSubSection2Id',
    ];

    /** @var list<string> */
    public const LEVEL_ORDER = [
        HrmsOrganogram::LEVEL_HEAD,
        HrmsOrganogram::LEVEL_WING,
        HrmsOrganogram::LEVEL_SECTION,
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ];

    /**
     * @return array<int, string>
     */
    public static function optionsForLevel(string $level, ?int $parentId, ?string $roleCode = null): array
    {
        if ($level !== HrmsOrganogram::LEVEL_HEAD && ! $parentId) {
            return [];
        }

        if (HrmsOrganogram::usesTierTables()) {
            return self::tierOptionsForLevel($level, $parentId, $roleCode);
        }

        $query = HrmsOrgUnit::query()
            ->active()
            ->where('level', $level)
            ->orderBy('sortOrder')
            ->orderBy('name');

        if ($level === HrmsOrganogram::LEVEL_HEAD) {
            return $query->pluck('name', 'id')->all();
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
    private static function tierOptionsForLevel(string $level, ?int $parentId, ?string $roleCode): array
    {
        $filterRole = HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($level, $roleCode);

        return match ($level) {
            HrmsOrganogram::LEVEL_HEAD => HrmsOrgHead::query()->active()->orderBy('name')->pluck('name', 'id')->all(),
            HrmsOrganogram::LEVEL_WING => HrmsOrgWing::query()
                ->active()
                ->where('headId', $parentId)
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (HrmsOrgWing $u): array => [$u->id => self::formatWingLabel($u)])
                ->all(),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection::query()
                ->active()
                ->where('wingId', $parentId)
                ->with('wing')
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->filter(fn (HrmsOrgSection $u): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier($u, $filterRole))
                ->mapWithKeys(fn (HrmsOrgSection $u): array => [$u->id => $u->name.' · '.($u->wing?->name ?? '')])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection1::query()
                ->active()
                ->where('sectionId', $parentId)
                ->with('section')
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->filter(fn (HrmsOrgSection1 $u): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier($u, $filterRole))
                ->mapWithKeys(fn (HrmsOrgSection1 $u): array => [$u->id => $u->name.' · '.($u->section?->name ?? '')])
                ->all(),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrgSection2::query()
                ->active()
                ->where('section1Id', $parentId)
                ->with('section1')
                ->orderBy('sortOrder')
                ->orderBy('name')
                ->get()
                ->filter(fn (HrmsOrgSection2 $u): bool => HrmsEmployeeRoleOrgPlacement::nodeMatchesRoleTier($u, $filterRole))
                ->mapWithKeys(fn (HrmsOrgSection2 $u): array => [$u->id => $u->name.' · '.($u->section1?->name ?? '')])
                ->all(),
            default => [],
        };
    }

    public static function formatWingLabel(HrmsOrgWing $wing): string
    {
        return filled($wing->code)
            ? $wing->name.' ('.$wing->code.')'
            : $wing->name;
    }

    public static function formatOptionLabel(HrmsOrgUnit $unit): string
    {
        $unit->loadMissing('parent.parent');

        if ($unit->level === HrmsOrganogram::LEVEL_SECTION && $unit->parent) {
            return $unit->name.' · '.$unit->parent->name;
        }

        if ($unit->level === HrmsOrganogram::LEVEL_SUB_SECTION_1 && $unit->parent) {
            return $unit->name.' · '.$unit->parent->name;
        }

        if ($unit->level === HrmsOrganogram::LEVEL_SUB_SECTION_2 && $unit->parent) {
            return $unit->name.' · '.$unit->parent->name;
        }

        return filled($unit->code)
            ? $unit->name.' ('.$unit->code.')'
            : $unit->name;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeForSave(array $data): array
    {
        $headId = HrmsOrganogram::headUnitId();
        $roleCode = $data['roleLevelCode'] ?? null;

        if ($headId && (filled($data['orgWingId'] ?? null) || HrmsNavttcRoleLevels::isHqHierarchy($roleCode))) {
            $data['orgHeadId'] = $headId;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN) {
            $data['orgWingId'] = null;
            $data['orgSectionId'] = null;
            $data['orgSubSection1Id'] = null;
            $data['orgSubSection2Id'] = null;
        }

        foreach (self::LEVEL_ORDER as $level) {
            $field = self::FIELD_BY_LEVEL[$level];
            $parentLevel = HrmsOrganogram::parentLevelFor($level);
            if (! $parentLevel) {
                continue;
            }
            $parentField = self::FIELD_BY_LEVEL[$parentLevel];
            if (blank($data[$parentField] ?? null)) {
                self::clearFromLevel($data, $level);
            }
        }

        if (blank($data['departmentId'] ?? null)) {
            $wingDept = self::legacyDepartmentIdForWing(
                filled($data['orgWingId'] ?? null) ? (int) $data['orgWingId'] : null,
            );
            if ($wingDept) {
                $data['departmentId'] = $wingDept;
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function departmentIdForPlacement(array $placement): ?int
    {
        return self::legacyDepartmentIdForWing(
            filled($placement['orgWingId'] ?? null) ? (int) $placement['orgWingId'] : null,
        );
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

    public static function formatPlacementPath(?int $headId, ?int $wingId, ?int $sectionId, ?int $ss1Id, ?int $ss2Id): string
    {
        if (HrmsOrganogram::usesTierTables()) {
            $parts = array_filter([
                $headId ? HrmsOrgHead::query()->whereKey($headId)->value('name') : null,
                $wingId ? HrmsOrgWing::query()->whereKey($wingId)->value('name') : null,
                $sectionId ? HrmsOrgSection::query()->whereKey($sectionId)->value('name') : null,
                $ss1Id ? HrmsOrgSection1::query()->whereKey($ss1Id)->value('name') : null,
                $ss2Id ? HrmsOrgSection2::query()->whereKey($ss2Id)->value('name') : null,
            ]);

            return implode(' › ', $parts);
        }

        $ids = array_filter([$headId, $wingId, $sectionId, $ss1Id, $ss2Id]);
        if ($ids === []) {
            return '';
        }

        /** @var Collection<int, HrmsOrgUnit> $units */
        $units = HrmsOrgUnit::query()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $parts = [];
        foreach ([$headId, $wingId, $sectionId, $ss1Id, $ss2Id] as $id) {
            if (! $id || ! $units->has($id)) {
                continue;
            }
            $parts[] = $units->get($id)->name;
        }

        return implode(' › ', $parts);
    }

    public static function legacyDepartmentIdForWing(?int $wingId): ?int
    {
        if (! $wingId) {
            return null;
        }

        if (HrmsOrganogram::usesTierTables()) {
            return HrmsOrgWing::query()->whereKey($wingId)->value('legacyDepartmentId');
        }

        $wing = HrmsOrgUnit::query()->find($wingId);

        return $wing?->legacyDepartmentId;
    }
}
