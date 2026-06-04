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
        ?int $departmentId,
        array $placement,
    ): array {
        if ($roleCode === HrmsNavttcRoleLevels::ROLE_EMPLOYEE) {
            return self::catalogOptionsAll();
        }

        if (! $roleCode || ! HrmsNavttcRoleLevels::isHqHierarchy($roleCode)) {
            return self::catalogOptionsByDepartment($departmentId);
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

        foreach (self::catalogRows($roleCode, $departmentId, $placement) as $des) {
            $label = $des->name.($des->level ? ' ('.$des->level.')' : '');
            $norm = strtolower($des->name);
            $labelsSeen[$norm] = true;
            $options['d:'.$des->id] = $label;
        }

        foreach (self::organogramPostOptions($roleCode, $placement) as $unitId => $label) {
            $plainName = trim((string) preg_replace('/\s*·.*$/', '', $label));
            $norm = strtolower($plainName);
            if ($norm !== '' && isset($labelsSeen[$norm])) {
                continue;
            }
            if ($norm !== '') {
                $labelsSeen[$norm] = true;
            }
            $options['u:'.$unitId] = $label;
        }

        return self::sortOptions($options, $departmentId);
    }

    /**
     * @param  array<string, string>  $options
     * @return array<string, string>
     */
    private static function sortOptions(array $options, ?int $preferredDepartmentId): array
    {
        if (! $preferredDepartmentId) {
            asort($options);

            return $options;
        }

        uasort($options, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return $options;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function resolvePickIntoData(array &$data, ?string $pick): void
    {
        if (! filled($pick)) {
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
                isset($data['departmentId']) ? (int) $data['departmentId'] : null,
            );
        } elseif (str_starts_with($pick, 'd:')) {
            $data['designationId'] = (int) substr($pick, 2);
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

        if ($unit->legacyDepartmentId) {
            $data['departmentId'] = $unit->legacyDepartmentId;
        }
    }

    private static function resolveCatalogIdForUnit(?string $roleCode, ?HrmsOrgUnit $unit, ?int $departmentId): ?int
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

        $rows = self::catalogRows($roleCode, $departmentId, null);

        return $rows->first()?->id;
    }

    /**
     * @param  array<string, mixed>|null  $placement
     * @return Collection<int, HrmsDesignation>
     */
    private static function catalogRows(?string $roleCode, ?int $departmentId, ?array $placement): Collection
    {
        $role = HrmsNavttcRoleLevels::get($roleCode);
        if (! $role) {
            return collect();
        }

        $query = HrmsDesignation::query()->active()->orderBy('name', 'asc');

        $isHq = HrmsNavttcRoleLevels::isHqHierarchy($roleCode);
        if (! $isHq && $departmentId) {
            $query->where('departmentId', $departmentId);
        }

        $matched = $query->get()->filter(function (HrmsDesignation $des) use ($role, $roleCode, $placement) {
            if (! HrmsNavttcRoleLevels::designationTitleMatchesRole($des->name, $roleCode)) {
                return false;
            }

            if ($placement !== null && ! HrmsDesignationPlacement::matchesEmployeePlacement($des, $placement, $roleCode)) {
                return false;
            }

            $bps = HrmsNavttcRoleLevels::parseBpsFromLevel($des->level);
            if ($bps === null) {
                return true;
            }

            return $bps === $role['bps'];
        });

        if (! $isHq || ! $departmentId) {
            return $matched->values();
        }

        $preferred = $matched->filter(fn (HrmsDesignation $d) => (int) $d->departmentId === $departmentId);
        if ($preferred->isNotEmpty() && $preferred->count() === $matched->count()) {
            return $preferred->values();
        }

        return $matched->values();
    }

    /**
     * @param  array<string, mixed>  $placement
     * @return array<int, string>
     */
    private static function organogramPostOptions(?string $roleCode, array $placement): array
    {
        $options = [];

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR && filled($placement['orgWingId'] ?? null)) {
            foreach (self::unitsUnderParent(
                (int) $placement['orgWingId'],
                HrmsOrganogram::LEVEL_SECTION,
                HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            ) as $unit) {
                $options[$unit->id] = $unit->name.' · '.($unit->parent?->name ?? '');
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR) {
            $ddUnits = filled($placement['orgWingId'] ?? null)
                ? self::deputyDirectorsUnderWing((int) $placement['orgWingId'])
                : (filled($placement['orgSectionId'] ?? null)
                    ? self::unitsUnderParent(
                        (int) $placement['orgSectionId'],
                        HrmsOrganogram::LEVEL_SUB_SECTION_1,
                        HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
                    )
                    : collect());

            foreach ($ddUnits as $unit) {
                $section = $unit->parent;
                $options[$unit->id] = $section
                    ? $unit->name.' · '.$section->name
                    : HrmsEmployeeOrgPlacement::formatOptionLabel($unit);
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR) {
            $adUnits = filled($placement['orgWingId'] ?? null)
                ? self::assistantDirectorsUnderWing((int) $placement['orgWingId'])
                : (filled($placement['orgSubSection1Id'] ?? null)
                    ? self::unitsUnderParent(
                        (int) $placement['orgSubSection1Id'],
                        HrmsOrganogram::LEVEL_SUB_SECTION_2,
                        HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
                    )
                    : collect());

            foreach ($adUnits as $unit) {
                $dd = $unit->parent;
                $options[$unit->id] = $dd
                    ? $unit->name.' · '.$dd->name
                    : HrmsEmployeeOrgPlacement::formatOptionLabel($unit);
            }
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL && filled($placement['orgWingId'] ?? null)) {
            $wing = HrmsOrgUnit::query()->find((int) $placement['orgWingId']);
            if ($wing) {
                $options[$wing->id] = HrmsEmployeeOrgPlacement::formatOptionLabel($wing);
            }
        }

        return $options;
    }

    /**
     * All AD (sub_section_2) units under every DD in a wing.
     *
     * @return Collection<int, HrmsOrgUnit>
     */
    private static function assistantDirectorsUnderWing(int $wingId): Collection
    {
        $sectionIds = HrmsOrgUnit::query()
            ->active()
            ->where('parentId', $wingId)
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->pluck('id');

        if ($sectionIds->isEmpty()) {
            return collect();
        }

        $ddIds = HrmsOrgUnit::query()
            ->active()
            ->whereIn('parentId', $sectionIds, 'and', false)
            ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_1)
            ->pluck('id');

        if ($ddIds->isEmpty()) {
            return collect();
        }

        return HrmsOrgUnit::query()
            ->active()
            ->whereIn('parentId', $ddIds, 'and', false)
            ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_2)
            ->with('parent')
            ->orderBy('sortOrder', 'asc')
            ->orderBy('name', 'asc')
            ->get()
            ->filter(fn (HrmsOrgUnit $u) => HrmsEmployeeRoleOrgPlacement::nodeMatchesRole(
                $u,
                HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            ));
    }

    /**
     * All DD (sub_section_1) units under every Director (section) in a wing.
     *
     * @return Collection<int, HrmsOrgUnit>
     */
    private static function deputyDirectorsUnderWing(int $wingId): Collection
    {
        $sectionIds = HrmsOrgUnit::query()
            ->active()
            ->where('parentId', $wingId)
            ->where('level', HrmsOrganogram::LEVEL_SECTION)
            ->pluck('id');

        if ($sectionIds->isEmpty()) {
            return collect();
        }

        return HrmsOrgUnit::query()
            ->active()
            ->whereIn('parentId', $sectionIds, 'and', false)
            ->where('level', HrmsOrganogram::LEVEL_SUB_SECTION_1)
            ->with('parent')
            ->orderBy('sortOrder', 'asc')
            ->orderBy('name', 'asc')
            ->get()
            ->filter(fn (HrmsOrgUnit $u) => HrmsEmployeeRoleOrgPlacement::nodeMatchesRole(
                $u,
                HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            ));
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
    private static function catalogOptionsByDepartment(?int $departmentId): array
    {
        if (! $departmentId) {
            return [];
        }

        return HrmsDesignation::query()
            ->active()
            ->where('departmentId', $departmentId)
            ->orderBy('name', 'asc')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id) => ['d:'.$id => $name])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private static function catalogOptionsAll(): array
    {
        return HrmsDesignation::query()
            ->active()
            ->orderBy('name', 'asc')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id) => ['d:'.$id => $name])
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
