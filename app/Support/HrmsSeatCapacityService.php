<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use Illuminate\Support\Facades\Schema;

/**
 * Determines seat capacity for a given org hierarchy node.
 *
 * Each org-unit post row (Wing / Director / DD / AD) is one seat.
 * "Seats filled" = number of active employees placed on that unit via the matching org FK.
 */
final class HrmsSeatCapacityService
{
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
        $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level] ?? null;

        if (! $field || ! Schema::hasTable('hrms_employees')) {
            return 0;
        }

        $roleCodes = self::roleCodesTargetingLevel($level);
        if ($roleCodes === []) {
            return 0;
        }

        $employeeIds = HrmsEmployee::query()
            ->active()
            ->where($field, $unitId)
            ->whereIn('roleLevelCode', $roleCodes)
            ->when($excludeEmployeeId, fn ($q) => $q->where('id', '!=', $excludeEmployeeId))
            ->pluck('id');

        $anyRoleIds = HrmsEmployee::query()
            ->active()
            ->where($field, $unitId)
            ->when($excludeEmployeeId, fn ($q) => $q->where('id', '!=', $excludeEmployeeId))
            ->get(['id', 'roleLevelCode']);

        // Also count current postings (in case employee FKs lagged behind a posting save).
        $postingIds = collect();
        if (Schema::hasTable('hrms_employee_postings') && Schema::hasColumn('hrms_employee_postings', $field)) {
            $postingIds = \Illuminate\Support\Facades\DB::table('hrms_employee_postings as p')
                ->join('hrms_employees as e', 'e.id', '=', 'p.employeeId')
                ->where('p.isCurrent', true)
                ->where('p.'.$field, $unitId)
                ->where('e.isActive', true)
                ->where('e.status', 'active')
                ->whereIn('e.roleLevelCode', $roleCodes)
                ->when($excludeEmployeeId, fn ($q) => $q->where('e.id', '!=', $excludeEmployeeId))
                ->pluck('e.id');

            $employeeIds = $employeeIds->merge($postingIds)->unique();
        }

        $count = $employeeIds->count();

        // #region agent log
        if (in_array($level, [HrmsOrganogram::LEVEL_SUB_SECTION_1, HrmsOrganogram::LEVEL_SECTION], true)) {
            file_put_contents(base_path('debug-3dfed5.log'), json_encode([
                'sessionId' => '3dfed5',
                'hypothesisId' => 'A,D',
                'location' => 'HrmsSeatCapacityService.php:filledSeatsAt',
                'message' => 'filled seats computation',
                'data' => [
                    'level' => $level,
                    'unitId' => $unitId,
                    'field' => $field,
                    'roleCodes' => $roleCodes,
                    'excludeEmployeeId' => $excludeEmployeeId,
                    'matchedEmployeeIds' => $employeeIds->values()->all(),
                    'anyRoleOnUnit' => $anyRoleIds->map(fn ($e) => ['id' => $e->id, 'role' => $e->roleLevelCode])->all(),
                    'postingMatchedIds' => $postingIds->values()->all(),
                    'count' => $count,
                ],
                'timestamp' => (int) (microtime(true) * 1000),
            ])."\n", FILE_APPEND);
        }
        // #endregion

        return $count;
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
     * @param  array<int|string, string>  $options
     * @return array<int|string, string>
     */
    public static function filterVacantOptions(
        string $level,
        array $options,
        ?int $excludeEmployeeId = null,
    ): array {
        $vacant = [];

        foreach ($options as $id => $label) {
            $unitId = (int) $id;
            if ($unitId <= 0) {
                continue;
            }

            if (self::isAtCapacity($level, $unitId, $excludeEmployeeId)) {
                continue;
            }

            $vacant[$id] = $label.self::optionSuffix($level, $unitId, $excludeEmployeeId);
        }

        return $vacant;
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
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => (int) ($data['orgSubSection2Id'] ?? 0),
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => (int) ($data['orgSubSection1Id'] ?? 0),
            HrmsOrganogram::LEVEL_SECTION => (int) ($data['orgSectionId'] ?? 0),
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

        $section = HrmsOrgSection::query()
            ->where('name', $director)
            ->where('wingId', $wingModel->id)
            ->first();

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DIRECTOR) {
            return $section ? [HrmsOrganogram::LEVEL_SECTION, (int) $section->id] : [null, null];
        }

        if (! filled($dd) || ! $section) {
            return [null, null];
        }

        $ddModel = HrmsOrgSection1::query()
            ->where('name', $dd)
            ->where('sectionId', $section->id)
            ->first();

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR) {
            return $ddModel ? [HrmsOrganogram::LEVEL_SUB_SECTION_1, (int) $ddModel->id] : [null, null];
        }

        // AD / Assistant roles
        if (! filled($adPost) || ! $ddModel) {
            return [null, null];
        }

        $adModel = HrmsOrgSection2::query()
            ->where('name', $adPost)
            ->where('section1Id', $ddModel->id)
            ->first();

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
