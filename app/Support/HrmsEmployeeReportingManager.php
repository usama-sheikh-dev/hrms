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
     * @param  array<string, mixed>  $placement
     */
    public static function suggestId(array $placement, ?string $roleCode, ?int $excludeEmployeeId = null): ?int
    {
        if (! filled($roleCode) || $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN) {
            return null;
        }

        $current = HrmsNavttcRoleLevels::get($roleCode);
        if (! $current) {
            return null;
        }

        $supervisorOrder = max(1, (int) $current['order'] - 1);
        $supervisorCodes = collect(HrmsNavttcRoleLevels::all())
            ->filter(fn (array $meta, string $code): bool => (int) $meta['order'] === $supervisorOrder)
            ->keys()
            ->all();

        if ($supervisorCodes === []) {
            return null;
        }

        [$deepestLevel, $deepestUnitId] = self::deepestPlacement($placement);
        if (! $deepestLevel || ! $deepestUnitId) {
            return self::firstSupervisorAtHead($supervisorCodes, $placement, $excludeEmployeeId);
        }

        $parentLevel = HrmsOrganogram::parentLevelFor($deepestLevel);
        $searchLevels = $parentLevel
            ? self::ancestorLevelsFrom($parentLevel)
            : [$deepestLevel];

        foreach ($searchLevels as $level) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
            $unitId = $field ? ($placement[$field] ?? null) : null;
            if (! filled($unitId)) {
                continue;
            }

            $match = self::querySupervisors($supervisorCodes, $level, (int) $unitId, $excludeEmployeeId)->first();
            if ($match) {
                return $match->id;
            }
        }

        return self::firstSupervisorAtHead($supervisorCodes, $placement, $excludeEmployeeId);
    }

    /**
     * @param  array<string, mixed>  $placement
     * @return array{0: ?string, 1: ?int}
     */
    private static function deepestPlacement(array $placement): array
    {
        foreach (array_reverse(HrmsEmployeeOrgPlacement::LEVEL_ORDER) as $level) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level];
            $value = $placement[$field] ?? null;
            if (filled($value)) {
                return [$level, (int) $value];
            }
        }

        return [null, null];
    }

    /**
     * @return list<string>
     */
    private static function ancestorLevelsFrom(string $level): array
    {
        $levels = [];
        $current = $level;
        while ($current) {
            $levels[] = $current;
            $current = HrmsOrganogram::parentLevelFor($current);
        }

        return $levels;
    }

    /**
     * @param  list<string>  $supervisorCodes
     * @param  array<string, mixed>  $placement
     */
    private static function firstSupervisorAtHead(
        array $supervisorCodes,
        array $placement,
        ?int $excludeEmployeeId,
    ): ?int {
        $headId = $placement['orgHeadId'] ?? HrmsOrganogram::headUnitId();
        if (! $headId) {
            return null;
        }

        return self::querySupervisors(
            $supervisorCodes,
            HrmsOrganogram::LEVEL_HEAD,
            (int) $headId,
            $excludeEmployeeId,
        )->first()?->id;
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
            ->where('status', 'active')
            ->where('isActive', true)
            ->whereIn('roleLevelCode', $supervisorCodes)
            ->where($field, $unitId)
            ->orderBy('firstName')
            ->orderBy('lastName');

        if ($excludeEmployeeId) {
            $query->whereKeyNot($excludeEmployeeId);
        }

        return $query->get();
    }
}
