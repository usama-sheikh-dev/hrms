<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use Illuminate\Support\Collection;

final class HrmsEmployeeReportingManager
{
    /**
     * Suggest a reporting manager from HQ organogram parent placement and role hierarchy.
     *
     * NAVTTC HQ cascade:
     * - Assistant Director → Deputy Director at the selected DD post (org sub-section 1)
     * - Deputy Director → Director at the selected director section (org section)
     * - Director → Director General at the selected wing (org wing)
     *
     * @param  array<string, mixed>  $placement
     */
    public static function suggestId(array $placement, ?string $roleCode, ?int $excludeEmployeeId = null): ?int
    {
        return self::matchingSupervisors($placement, $roleCode, $excludeEmployeeId)->first()?->id;
    }

    /**
     * @return array<int, string>
     */
    public static function selectOptions(
        array $placement,
        ?string $roleCode,
        ?int $excludeEmployeeId = null,
        ?int $currentManagerId = null,
    ): array {
        $options = self::matchingSupervisors($placement, $roleCode, $excludeEmployeeId)
            ->mapWithKeys(fn (HrmsEmployee $employee): array => [
                $employee->id => self::formatSupervisorLabel($employee),
            ])
            ->all();

        if ($currentManagerId && ! array_key_exists($currentManagerId, $options)) {
            $current = HrmsEmployee::query()->with('designation')->find($currentManagerId);
            if ($current) {
                $options[$current->id] = self::formatSupervisorLabel($current);
            }
        }

        return $options;
    }

    /**
     * Active supervisors for the role level directly above the given role, scoped to organogram placement.
     *
     * @param  array<string, mixed>  $placement
     * @return Collection<int, HrmsEmployee>
     */
    public static function matchingSupervisors(
        array $placement,
        ?string $roleCode,
        ?int $excludeEmployeeId = null,
    ): Collection {
        if (! filled($roleCode) || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN) {
            return collect();
        }

        $current = HrmsNavttcRoleLevels::get($roleCode);
        if (! $current) {
            return collect();
        }

        $supervisorOrder = max(1, (int) $current['order'] - 1);
        $supervisorCodes = collect(HrmsNavttcRoleLevels::all())
            ->filter(fn (array $meta): bool => (int) $meta['order'] === $supervisorOrder)
            ->keys()
            ->all();

        if ($supervisorCodes === []) {
            return collect();
        }

        $placement = HrmsOrganogramTierBridge::enrichPlacementFromTierIds($placement);

        $matches = collect();

        foreach (self::supervisorScopes($roleCode, $placement) as [$level, $unitId]) {
            $matches = $matches->merge(
                self::querySupervisors($supervisorCodes, $level, $unitId, $excludeEmployeeId),
            );
        }

        return $matches
            ->unique('id')
            ->sortBy(fn (HrmsEmployee $employee): string => self::formatSupervisorLabel($employee))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $placement
     * @return list<array{0: string, 1: int}>
     */
    private static function supervisorScopes(string $roleCode, array $placement): array
    {
        $scopes = match ($roleCode) {
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT => self::scopeIfFilled(
                $placement,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
            ),
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => self::scopeIfFilled(
                $placement,
                HrmsOrganogram::LEVEL_SECTION,
            ),
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => self::scopeIfFilled(
                $placement,
                HrmsOrganogram::LEVEL_WING,
            ),
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => self::scopeIfFilled(
                $placement,
                HrmsOrganogram::LEVEL_HEAD,
            ),
            HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR => self::scopeIfFilled(
                $placement,
                HrmsOrganogram::LEVEL_HEAD,
            ),
            default => [],
        };

        if ($scopes !== []) {
            return $scopes;
        }

        return self::legacySupervisorScopes($placement);
    }

    /**
     * @param  array<string, mixed>  $placement
     * @return list<array{0: string, 1: int}>
     */
    private static function scopeIfFilled(array $placement, string $level): array
    {
        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
        $value = $field ? ($placement[$field] ?? null) : null;

        if (! filled($value)) {
            return [];
        }

        return [[$level, (int) $value]];
    }

    /**
     * @param  array<string, mixed>  $placement
     * @return list<array{0: string, 1: int}>
     */
    private static function legacySupervisorScopes(array $placement): array
    {
        $scopes = [];
        foreach (array_reverse(HrmsEmployeeOrgPlacement::LEVEL_ORDER) as $level) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level];
            $value = $placement[$field] ?? null;
            if (! filled($value)) {
                continue;
            }

            $parentLevel = HrmsOrganogram::parentLevelFor($level);
            if (! $parentLevel) {
                continue;
            }

            $scopes[] = [$parentLevel, (int) $value];

            break;
        }

        return $scopes;
    }

    /**
     * @param  list<string>  $supervisorCodes
     * @return Collection<int, HrmsEmployee>
     */
    private static function querySupervisors(
        array $supervisorCodes,
        string $level,
        int $unitId,
        ?int $excludeEmployeeId,
    ): Collection {
        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
        if (! $field) {
            return collect();
        }

        $query = HrmsEmployee::query()
            ->with('designation.orgType')
            ->where('status', 'active')
            ->where('isActive', true)
            ->where($field, $unitId)
            ->orderBy('fullName');

        HrmsDesignationPlacement::constrainEmployeesByRoleCodes($query, $supervisorCodes);

        if ($excludeEmployeeId) {
            $query->whereKeyNot($excludeEmployeeId);
        }

        return $query->get();
    }

    private static function formatSupervisorLabel(HrmsEmployee $employee): string
    {
        $designation = $employee->designation?->name;

        if (filled($designation)) {
            return trim($employee->full_name.' · '.$designation);
        }

        return $employee->full_name;
    }
}
