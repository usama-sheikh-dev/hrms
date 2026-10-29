<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsOrgDirector;
use Illuminate\Support\Facades\Schema;

/**
 * Determines seat capacity for a given org hierarchy node.
 *
 * Each org-unit post row (Wing / Director / DD / AD) is one seat.
 * "Seats filled" = distinct active employees on that unit via primary placement,
 * current posting, or an active charge (same org FK) — so two charges cannot
 * share one vacant seat.
 */
final class HrmsSeatCapacityService
{
    /** @var array<string, bool> */
    private static array $schemaTableCache = [];

    /** @var array<string, bool> */
    private static array $schemaColumnCache = [];

    private static function schemaHasTable(string $table): bool
    {
        if (! array_key_exists($table, self::$schemaTableCache)) {
            self::$schemaTableCache[$table] = Schema::hasTable($table);
        }

        return self::$schemaTableCache[$table];
    }

    private static function schemaHasColumn(string $table, string $column): bool
    {
        $key = $table.'.'.$column;
        if (! array_key_exists($key, self::$schemaColumnCache)) {
            self::$schemaColumnCache[$key] = Schema::hasColumn($table, $column);
        }

        return self::$schemaColumnCache[$key];
    }

    /**
     * Count how many employees currently occupy the seat at the given org unit (tier ID).
     * Only active employees whose role targets this level are counted (e.g. Directors for a
     * section seat) — not subordinates who merely inherit the parent org FK.
     * $level is one of HrmsOrganogram::LEVEL_* constants.
     * $unitId is the tier table primary key (not the legacy hrms_org_units id).
     * $excludeEmployeeId optionally excludes an existing employee (used on edit).
     */
    public static function filledSeatsAt(string $level, int $unitId, ?int $excludeEmployeeId = null): int
    {
        if ($unitId <= 0) {
            return 0;
        }

        return self::filledSeatsForUnits($level, [$unitId], $excludeEmployeeId)[$unitId] ?? 0;
    }

    /**
     * Role codes that occupy a seat at the given organogram level.
     *
     * @return list<string>
     */
    public static function roleCodesTargetingLevel(string $level): array
    {
        $codes = [];

        foreach (HrmsEmployeeRoleOrgPlacement::TARGET_LEVEL as $roleCode => $targetLevel) {
            if ($targetLevel !== $level) {
                continue;
            }

            // ROLE_EMPLOYEE is listed under SECTION in TARGET_LEVEL but does not occupy HQ posts.
            if (HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleCode) !== $level) {
                continue;
            }

            $codes[] = $roleCode;
        }

        return $codes;
    }

    /**
     * Sanctioned seats for occupying a specific org-unit post.
     * Each Wing / Director / DD / AD row is one seat.
     */
    public static function sanctionedSeatsAt(string $level, int $unitId): int
    {
        if ($unitId <= 0) {
            return 0;
        }

        return match ($level) {
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => 1,
            default => 0,
        };
    }

    /**
     * Drop full seats from a level's select options. Labels include availability suffix.
     *
     * Batches filled-seat lookups (2 queries max) instead of per-option N+1.
     *
     * Occupied seats (including the current employee's own seat) are omitted so they
     * are not shown as "(N available)". Pass $retainUnitId to keep an already-selected
     * seat in the list labeled "(current)" for display/re-save.
     *
     * @param  array<int|string, string>  $options
     * @return array<int|string, string>
     */
    public static function filterVacantOptions(
        string $level,
        array $options,
        ?int $excludeEmployeeId = null,
        ?int $retainUnitId = null,
    ): array {
        if ($options === []) {
            return [];
        }

        $unitIds = [];
        foreach (array_keys($options) as $id) {
            $unitId = (int) $id;
            if ($unitId > 0) {
                $unitIds[] = $unitId;
            }
        }

        $filledByUnit = self::filledSeatsForUnits($level, $unitIds, $excludeEmployeeId);
        $vacant = [];

        foreach ($options as $id => $label) {
            $unitId = (int) $id;
            if ($unitId <= 0) {
                continue;
            }

            $sanctioned = self::sanctionedSeatsAt($level, $unitId);
            if ($sanctioned <= 0) {
                $vacant[$id] = $label;

                continue;
            }

            $filled = $filledByUnit[$unitId] ?? 0;
            if ($filled >= $sanctioned) {
                continue;
            }

            $available = max(0, $sanctioned - $filled);
            $vacant[$id] = $label.($available <= 0 ? ' (Full)' : ' ('.$available.' available)');
        }

        $retainUnitId = $retainUnitId && $retainUnitId > 0 ? $retainUnitId : null;
        if (
            $retainUnitId !== null
            && ! array_key_exists($retainUnitId, $vacant)
            && ! array_key_exists((string) $retainUnitId, $vacant)
        ) {
            $baseLabel = $options[$retainUnitId]
                ?? $options[(string) $retainUnitId]
                ?? null;
            if (filled($baseLabel)) {
                $vacant[(string) $retainUnitId] = $baseLabel.' ('.__('current').')';
            }
        }

        return $vacant;
    }

    /**
     * Keep only seats that already have a post-holder (for reporting placement).
     * Labels include the occupant name when available.
     *
     * @param  array<int|string, string>  $options
     * @return array<int|string, string>
     */
    public static function filterOccupiedOptions(
        string $level,
        array $options,
        ?int $excludeEmployeeId = null,
    ): array {
        if ($options === []) {
            return [];
        }

        $unitIds = [];
        foreach (array_keys($options) as $id) {
            $unitId = (int) $id;
            if ($unitId > 0) {
                $unitIds[] = $unitId;
            }
        }

        $filledByUnit = self::filledSeatsForUnits($level, $unitIds, $excludeEmployeeId);
        $occupantLabels = HrmsReportingOrgPlacement::occupantLabelsForUnits(
            $level,
            $unitIds,
            $excludeEmployeeId,
        );
        $occupied = [];

        foreach ($options as $id => $label) {
            $unitId = (int) $id;
            if ($unitId <= 0) {
                continue;
            }

            $filled = $filledByUnit[$unitId] ?? 0;
            if ($filled <= 0) {
                continue;
            }

            $occupant = $occupantLabels[$unitId] ?? null;
            $occupied[$id] = $occupant
                ? $label.' — '.$occupant
                : $label.' — '.__('Occupied');
        }

        return $occupied;
    }

    /**
     * Filled seat counts for many units at one level
     * (employees + current postings + active charges).
     *
     * @param  list<int>  $unitIds
     * @return array<int, int> unitId => filled count
     */
    public static function filledSeatsForUnits(
        string $level,
        array $unitIds,
        ?int $excludeEmployeeId = null,
    ): array {
        $unitIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $unitIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($unitIds === []) {
            return [];
        }

        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;
        if (! $field || ! self::schemaHasTable('hrms_employees')) {
            return array_fill_keys($unitIds, 0);
        }

        $roleCodes = self::roleCodesTargetingLevel($level);
        if ($roleCodes === []) {
            return array_fill_keys($unitIds, 0);
        }

        /** @var array<int, array<int, true>> $occupantIdsByUnit */
        $occupantIdsByUnit = [];
        foreach ($unitIds as $unitId) {
            $occupantIdsByUnit[$unitId] = [];
        }

        $employeeQuery = HrmsEmployee::query()
            ->active()
            ->whereIn($field, $unitIds)
            ->when($excludeEmployeeId, fn ($q) => $q->where('id', '!=', $excludeEmployeeId));
        HrmsDesignationPlacement::constrainEmployeesByRoleCodes($employeeQuery, $roleCodes);
        $employeeRows = $employeeQuery->get(['id', $field]);

        foreach ($employeeRows as $row) {
            $unitId = (int) $row->{$field};
            $occupantIdsByUnit[$unitId][(int) $row->id] = true;
        }

        if (self::schemaHasTable('hrms_employee_postings') && self::schemaHasColumn('hrms_employee_postings', $field)) {
            $postingQuery = \Illuminate\Support\Facades\DB::table('hrms_employee_postings as p')
                ->join('hrms_employees as e', 'e.id', '=', 'p.employeeId')
                ->where('p.isCurrent', true)
                ->whereIn('p.'.$field, $unitIds)
                ->where('e.isActive', true)
                ->where('e.status', 'active')
                ->when($excludeEmployeeId, fn ($q) => $q->where('e.id', '!=', $excludeEmployeeId));
            HrmsDesignationPlacement::constrainEmployeesTableByRoleCodes($postingQuery, $roleCodes, 'e');
            $postingRows = $postingQuery->get(['e.id as employee_id', 'p.'.$field.' as unit_id']);

            foreach ($postingRows as $row) {
                $unitId = (int) $row->unit_id;
                $occupantIdsByUnit[$unitId][(int) $row->employee_id] = true;
            }
        }

        // Active charges occupy the same HQ seat FKs — block a second charge (or posting) on a filled seat.
        if (self::schemaHasTable('hrms_employee_charges') && self::schemaHasColumn('hrms_employee_charges', $field)) {
            $today = now()->toDateString();
            $chargeQuery = \Illuminate\Support\Facades\DB::table('hrms_employee_charges as c')
                ->where('c.status', 'active')
                ->where(function ($q) use ($today): void {
                    $q->whereNull('c.endDate')
                        ->orWhereDate('c.endDate', '>=', $today);
                })
                ->whereIn('c.'.$field, $unitIds)
                ->when($excludeEmployeeId, fn ($q) => $q->where('c.employeeId', '!=', $excludeEmployeeId));
            // Charges store Regular designationId; same orgType filter as employees/postings.
            HrmsDesignationPlacement::constrainEmployeesTableByRoleCodes($chargeQuery, $roleCodes, 'c');
            $chargeRows = $chargeQuery->get(['c.employeeId as employee_id', 'c.'.$field.' as unit_id']);

            foreach ($chargeRows as $row) {
                $unitId = (int) $row->unit_id;
                $occupantIdsByUnit[$unitId][(int) $row->employee_id] = true;
            }
        }

        $counts = [];
        foreach ($unitIds as $unitId) {
            $counts[$unitId] = count($occupantIdsByUnit[$unitId] ?? []);
        }

        return $counts;
    }

    /**
     * Available seats = sanctioned − filled.
     * Returns 0 when over-capacity, never negative.
     */
    public static function availableSeatsAt(string $level, int $unitId, ?int $excludeEmployeeId = null): int
    {
        $sanctioned = self::sanctionedSeatsAt($level, $unitId);
        $filled = self::filledSeatsAt($level, $unitId, $excludeEmployeeId);

        return max(0, $sanctioned - $filled);
    }

    /**
     * Returns true when the unit is at or over capacity.
     */
    public static function isAtCapacity(string $level, int $unitId, ?int $excludeEmployeeId = null): bool
    {
        $sanctioned = self::sanctionedSeatsAt($level, $unitId);

        if ($sanctioned <= 0) {
            return false;
        }

        return self::filledSeatsAt($level, $unitId, $excludeEmployeeId) >= $sanctioned;
    }

    /**
     * Resolve the org unit ID and level from the employee form data array,
     * targeting the most-specific placement level that the role uses.
     *
     * Returns [level, tierId] or [null, null] if not determinable.
     *
     * @param  array<string, mixed>  $data
     * @return array{string|null, int|null}
     */
    public static function resolveFromFormData(array $data): array
    {
        $roleCode = $data['roleLevelCode'] ?? null;

        if (! filled($roleCode)) {
            return [null, null];
        }

        $targetLevel = HrmsEmployeeRoleOrgPlacement::targetLevelForRole($roleCode);
        if ($targetLevel) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel] ?? null;
            $targetId = $field ? (int) ($data[$field] ?? 0) : 0;
            if ($targetId > 0) {
                return [$targetLevel, $targetId];
            }
        }

        // HQ post roles may still use navttc name keys (legacy form).
        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            $officeScope = $data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

            if (! HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
                return [null, null];
            }

            return self::resolveFromNavttcKeys(
                $roleCode,
                $data['navttcWing'] ?? null,
                $data['navttcDirector'] ?? null,
                $data['navttcDd'] ?? null,
                $data['navttcAdPost'] ?? null,
            );
        }

        $checks = [
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => (int) ($data['assistantDirectorId'] ?? 0),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => (int) ($data['deputyDirectorId'] ?? 0),
            HrmsOrganogram::LEVEL_SECTION => (int) ($data['directorId'] ?? 0),
            HrmsOrganogram::LEVEL_WING => (int) ($data['orgWingId'] ?? 0),
        ];

        foreach ($checks as $level => $id) {
            if ($id > 0) {
                return [$level, $id];
            }
        }

        return [null, null];
    }

    /**
     * @param  string|null  $roleCode
     * @param  string|null  $wing
     * @param  string|null  $director
     * @param  string|null  $dd
     * @param  string|null  $adPost
     * @return array{string|null, int|null}
     */
    private static function resolveFromNavttcKeys(
        ?string $roleCode,
        ?string $wing,
        ?string $director,
        ?string $dd,
        ?string $adPost,
    ): array {
        if (! filled($wing)) {
            return [null, null];
        }

        $wingModel = NavttcHqHierarchy::resolveWingModel($wing);

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL) {
            return $wingModel ? [HrmsOrganogram::LEVEL_WING, (int) $wingModel->id] : [null, null];
        }

        if (! filled($director) || ! $wingModel) {
            return [null, null];
        }

        $section = NavttcHqHierarchy::resolveDirectorModel(
            is_string($director) ? $director : null,
            $wingModel,
        );

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR) {
            return $section ? [HrmsOrganogram::LEVEL_SECTION, (int) $section->id] : [null, null];
        }

        if (! filled($dd) || ! $section) {
            return [null, null];
        }

        $ddModel = NavttcHqHierarchy::resolveDeputyDirectorModel(
            is_string($dd) ? $dd : null,
            $section,
        );

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR) {
            return $ddModel ? [HrmsOrganogram::LEVEL_SUB_SECTION_1, (int) $ddModel->id] : [null, null];
        }

        // AD / Assistant roles
        if (! filled($adPost) || ! $ddModel) {
            return [null, null];
        }

        $adModel = NavttcHqHierarchy::resolveAssistantDirectorModel(
            is_string($adPost) ? $adPost : null,
            $ddModel,
        );

        return $adModel ? [HrmsOrganogram::LEVEL_SUB_SECTION_2, (int) $adModel->id] : [null, null];
    }

    /**
     * Human-readable capacity summary: "2 / 3 filled" or "Full (3 / 3)".
     */
    public static function capacitySummary(string $level, int $unitId): string
    {
        $sanctioned = self::sanctionedSeatsAt($level, $unitId);

        if ($sanctioned <= 0) {
            return '—';
        }

        $filled = self::filledSeatsAt($level, $unitId);
        $prefix = $filled >= $sanctioned ? 'Full ' : '';

        return $prefix.'('.$filled.' / '.$sanctioned.')';
    }

    /**
     * Seat availability label for a dropdown option (used in navttcAdPost options).
     * Returns e.g. " (1 available)" or " (Full)".
     */
    public static function optionSuffix(string $level, int $unitId, ?int $excludeEmployeeId = null): string
    {
        $sanctioned = self::sanctionedSeatsAt($level, $unitId);

        if ($sanctioned <= 0) {
            return '';
        }

        $available = self::availableSeatsAt($level, $unitId, $excludeEmployeeId);

        return $available <= 0 ? ' (Full)' : ' ('.$available.' available)';
    }
}
