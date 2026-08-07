<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsOrgUnit;
use Illuminate\Support\Collection;

final class HrmsEmployeeDesignationOptions
{
    /**
     * @param  array<string, mixed>  $placement
     * @return array<string, string> pick value => label
     */
    public static function optionsForForm(
        ?string $roleCode,
        ?int $orgWingId,
        array $placement,
    ): array {
        if ($roleCode === HrmsNavttcRoleLevels::ROLE_EMPLOYEE) {
            return self::catalogOptionsAll();
        }

        if (! $roleCode || ! HrmsNavttcRoleLevels::isHqHierarchy($roleCode)) {
            return self::catalogOptionsByWing($orgWingId);
        }

        if (! HrmsEmployeeRoleOrgPlacement::isPlacementComplete($placement, $roleCode)) {
            return [];
        }

        $role = HrmsNavttcRoleLevels::get($roleCode);
        if (! $role) {
            return [];
        }

        $options = [];
        $labelsSeen = [];

        foreach (self::catalogRows($roleCode, $orgWingId, $placement) as $des) {
            $label = $des->name;
            $norm = strtolower($des->name);
            $labelsSeen[$norm] = true;
            $options['d:'.$des->id] = $label;
        }

        foreach (self::organogramPostOptions($roleCode, $placement) as $pickKey => $label) {
            $plainName = trim((string) preg_replace('/\s*·.*$/', '', $label));
            $norm = strtolower($plainName);
            if ($norm !== '' && isset($labelsSeen[$norm])) {
                continue;
            }
            if ($norm !== '') {
                $labelsSeen[$norm] = true;
            }
            $options[$pickKey] = $label;
        }

        if ($options !== [] && self::shouldPreferOrganogramPostsOnly($roleCode, $placement)) {
            return self::sortOptions(
                array_filter(
                    $options,
                    static fn (string $key): bool => str_starts_with($key, 'u:') || str_starts_with($key, 't:'),
                    ARRAY_FILTER_USE_KEY,
                ),
                $orgWingId,
            );
        }

        return self::sortOptions($options, $orgWingId);
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    private static function shouldPreferOrganogramPostsOnly(?string $roleCode, array $placement): bool
    {
        if (! HrmsNavttcRoleLevels::isHqHierarchy($roleCode)) {
            return false;
        }

        return filled($placement['orgWingId'] ?? null)
            && filled($placement['orgSectionId'] ?? null);
    }

    /**
     * @param  array<string, string>  $options
     * @return array<string, string>
     */
    private static function sortOptions(array $options, ?int $preferredOrgWingId): array
    {
        if (! $preferredOrgWingId) {
            asort($options);

            return $options;
        }

        uasort($options, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return $options;
    }

    /**
     * @param  array<string, mixed>  $placement
     * @return array<int, string>
     */
    private static function organogramPostOptions(?string $roleCode, array $placement): array
    {
        $placement = HrmsOrganogramTierBridge::enrichPlacementFromTierIds($placement);
        $options = [];

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR && filled($placement['orgWingId'] ?? null)) {
            foreach (self::tierPostsUnderParent(
                HrmsOrganogram::LEVEL_SECTION,
                (int) $placement['orgWingId'],
                HrmsOrganogram::LEVEL_WING,
                HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            ) as $tierId => $label) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_SECTION, $tierId)] = $label;
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR && filled($placement['orgSectionId'] ?? null)) {
            foreach (self::tierPostsUnderParent(
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                (int) $placement['orgSectionId'],
                HrmsOrganogram::LEVEL_SECTION,
                HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            ) as $tierId => $label) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_SUB_SECTION_1, $tierId)] = $label;
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT) {
            foreach (self::tierPostsUnderParent(
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                (int) $placement['orgSubSection1Id'],
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            ) as $tierId => $label) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_SUB_SECTION_2, $tierId)] = $label;
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL && filled($placement['orgWingId'] ?? null)) {
            $name = HrmsOrganogramTierBridge::tierNameForLevel(
                HrmsOrganogram::LEVEL_WING,
                (int) $placement['orgWingId'],
            );
            if ($name) {
                $options[self::pickKeyForTier(HrmsOrganogram::LEVEL_WING, (int) $placement['orgWingId'])] = $name;
            }
        }

        return $options;
    }

    /**
     * @return array<int, string> tierId => label
     */
    private static function tierPostsUnderParent(
        string $childLevel,
        int $parentTierId,
        string $parentLevel,
        string $filterRoleCode,
    ): array {
        if (HrmsOrganogram::usesTierTables()) {
            return HrmsOrganogramTierBridge::tierOptionsForParent(
                $childLevel,
                $parentTierId,
                HrmsEmployeeRoleOrgPlacement::filterRoleForLevel($childLevel, $filterRoleCode),
            );
        }

        $parentField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$parentLevel] ?? null;
        if (! $parentField) {
            return [];
        }

        $placement = [$parentField => $parentTierId];

        return match ($childLevel) {
            HrmsOrganogram::LEVEL_SECTION => self::legacyUnitsUnderParent(
                $parentTierId,
                HrmsOrganogram::LEVEL_SECTION,
                HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => self::legacyUnitsUnderParent(
                $parentTierId,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            ),
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => self::legacyUnitsUnderParent(
                $parentTierId,
                HrmsOrganogram::LEVEL_SUB_SECTION_2,
                HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            ),
            default => [],
        };
    }

    /**
     * @return array<int, string>
     */
    private static function legacyUnitsUnderParent(int $parentId, string $level, string $filterRoleCode): array
    {
        return self::unitsUnderParent($parentId, $level, $filterRoleCode)
            ->mapWithKeys(fn (HrmsOrgUnit $unit): array => [$unit->id => $unit->name])
            ->all();
    }

    private static function pickKeyForTier(string $level, int $tierId): string
    {
        if (HrmsOrganogram::usesTierTables()) {
            $orgUnitId = \Illuminate\Support\Facades\DB::table('hrms_org_unit_tier_map')
                ->where('level', $level)
                ->where('tierId', $tierId)
                ->value('orgUnitId');

            if ($orgUnitId) {
                return 'u:'.(int) $orgUnitId;
            }
        }

        return 't:'.$level.':'.$tierId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function applyTierPickToPlacement(array &$data, string $pick): void
    {
        if (! preg_match('/^t:([^:]+):(\d+)$/', $pick, $matches)) {
            return;
        }

        $level = $matches[1];
        $tierId = (int) $matches[2];
        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;

        if ($field) {
            $data[$field] = $tierId;
        }

        foreach (HrmsOrganogramTierBridge::enrichPlacementFromTierIds($data) as $key => $value) {
            $data[$key] = $value;
        }

        $name = HrmsOrganogramTierBridge::tierNameForLevel($level, $tierId);
        if ($name) {
            $catalogId = HrmsDesignation::query()
                ->active()
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->value('id');

            if ($catalogId) {
                $data['designationId'] = (int) $catalogId;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function resolveDesignationFromOrgPlacement(array &$data): void
    {
        if (filled($data['designationId'] ?? null)) {
            return;
        }

        $roleCode = $data['roleLevelCode'] ?? null;
        if (! is_string($roleCode)) {
            return;
        }

        $targetLevel = HrmsEmployeeRoleOrgPlacement::TARGET_LEVEL[$roleCode] ?? null;
        $field = $targetLevel ? (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? null) : null;
        $tierId = $field ? ($data[$field] ?? null) : null;

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR) {
            $field = 'orgSubSection1Id';
            $tierId = $data[$field] ?? null;
            $targetLevel = HrmsOrganogram::LEVEL_SUB_SECTION_1;
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR
            || $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT) {
            $field = 'orgSubSection2Id';
            $tierId = $data[$field] ?? null;
            $targetLevel = HrmsOrganogram::LEVEL_SUB_SECTION_2;

            if (! filled($tierId)) {
                return;
            }
        }

        if (! filled($tierId) || ! $targetLevel) {
            return;
        }

        $name = HrmsOrganogramTierBridge::tierNameForLevel($targetLevel, (int) $tierId);
        if (! $name) {
            return;
        }

        $catalogId = HrmsDesignation::query()
            ->active()
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->value('id');

        if ($catalogId) {
            $data['designationId'] = (int) $catalogId;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function resolvePickIntoData(array &$data, ?string $pick): void
    {
        if (! filled($pick)) {
            return;
        }

        if (str_starts_with($pick, 't:')) {
            self::applyTierPickToPlacement($data, $pick);
            unset($data['designationPick']);

            return;
        }

        if (str_starts_with($pick, 'u:')) {
            $unitId = (int) substr($pick, 2);
            $unit = HrmsOrgUnit::query()->find($unitId);
            if ($unit) {
                self::applyUnitToPlacement($data, $unit);
            }
            $data['designationId'] = self::resolveCatalogIdForUnit(
                $data['roleLevelCode'] ?? null,
                $unit,
                isset($data['orgWingId']) ? (int) $data['orgWingId'] : null,
            );
        } elseif (str_starts_with($pick, 'd:')) {
            $designationId = (int) substr($pick, 2);
            $data['designationId'] = $designationId;

            $designation = HrmsDesignation::query()->find($designationId);
            if ($designation) {
                foreach (HrmsDesignationPlacement::fromRecord($designation) as $field => $value) {
                    if (filled($value)) {
                        $data[$field] = $value;
                    }
                }
            }
        } elseif (is_numeric($pick)) {
            $data['designationId'] = (int) $pick;
        }

        unset($data['designationPick']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function applyUnitToPlacement(array &$data, HrmsOrgUnit $unit): void
    {
        if (HrmsOrganogram::usesTierTables()) {
            HrmsOrganogramTierBridge::applyOrgUnitHierarchyToPlacement($data, $unit);

            return;
        }

        $current = $unit;
        while ($current) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$current->level] ?? null;
            if ($field) {
                $data[$field] = $current->id;
            }
            if (! $current->parentId) {
                break;
            }
            $current = HrmsOrgUnit::query()->find($current->parentId);
        }
    }

    private static function resolveCatalogIdForUnit(?string $roleCode, ?HrmsOrgUnit $unit, ?int $orgWingId): ?int
    {
        if (! $roleCode) {
            return null;
        }

        if ($unit) {
            $byName = HrmsDesignation::query()
                ->active()
                ->whereRaw('LOWER(name) = ?', [strtolower($unit->name)], 'and')
                ->value('id');
            if ($byName) {
                return (int) $byName;
            }
        }

        $rows = self::catalogRows($roleCode, $orgWingId, null);

        return $rows->first()?->id;
    }

    /**
     * @param  array<string, mixed>|null  $placement
     * @return Collection<int, HrmsDesignation>
     */
    private static function catalogRows(?string $roleCode, ?int $orgWingId, ?array $placement): Collection
    {
        $role = HrmsNavttcRoleLevels::get($roleCode);
        if (! $role) {
            return collect();
        }

        $query = HrmsDesignation::query()->active()->orderBy('name', 'asc');

        $isHq = HrmsNavttcRoleLevels::isHqHierarchy($roleCode);
        if (! $isHq && $orgWingId) {
            $query->where('orgWingId', $orgWingId);
        }

        $matched = $query->get()->filter(function (HrmsDesignation $des) use ($role, $roleCode, $placement) {
            if (! HrmsNavttcRoleLevels::designationTitleMatchesRole($des->name, $roleCode)) {
                return false;
            }

            if ($placement !== null && ! HrmsDesignationPlacement::matchesEmployeePlacement($des, $placement, $roleCode)) {
                return false;
            }

            $bps = HrmsNavttcRoleLevels::parseBpsFromLevel($des->payScaleGrade);
            if ($bps === null) {
                return true;
            }

            return $bps === $role['bps'];
        });

        if (! $isHq || ! $orgWingId) {
            return $matched->values();
        }

        $preferred = $matched->filter(fn (HrmsDesignation $d) => (int) $d->orgWingId === $orgWingId);
        if ($preferred->isNotEmpty() && $preferred->count() === $matched->count()) {
            return $preferred->values();
        }

        return $matched->values();
    }

    /**
     * @return Collection<int, HrmsOrgUnit>
     */
    private static function unitsUnderParent(int $parentId, string $level, string $filterRoleCode): Collection
    {
        return HrmsOrgUnit::query()
            ->active()
            ->where('parentId', $parentId)
            ->where('level', $level)
            ->with('parent')
            ->orderBy('sortOrder', 'asc')
            ->orderBy('name', 'asc')
            ->get()
            ->filter(fn (HrmsOrgUnit $u) => HrmsEmployeeRoleOrgPlacement::nodeMatchesRole($u, $filterRoleCode));
    }

    /**
     * @return array<string, string>
     */
    private static function catalogOptionsByWing(?int $orgWingId): array
    {
        if (! $orgWingId) {
            return [];
        }

        return HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->where('orgWingId', $orgWingId)
            ->orderBy('name', 'asc')
            ->get(['id', 'name'])
            ->filter(fn (HrmsDesignation $d): bool => trim((string) $d->name) !== '')
            ->mapWithKeys(fn (HrmsDesignation $d): array => ['d:'.$d->id => trim((string) $d->name)])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private static function catalogOptionsAll(): array
    {
        return HrmsDesignation::query()
            ->active()
            ->withNonEmptyName()
            ->orderBy('name', 'asc')
            ->get(['id', 'name'])
            ->filter(fn (HrmsDesignation $d): bool => trim((string) $d->name) !== '')
            ->mapWithKeys(fn (HrmsDesignation $d): array => ['d:'.$d->id => trim((string) $d->name)])
            ->all();
    }

    public static function pickValueForRecord(?string $roleCode, ?int $designationId, array $placement): ?string
    {
        if (! $designationId) {
            return null;
        }

        return 'd:'.$designationId;
    }
}
