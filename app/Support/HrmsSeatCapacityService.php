<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgUnit;
use App\Models\HrmsOrgWing;
use Illuminate\Support\Facades\Schema;

/**
 * Determines seat capacity for a given org hierarchy node.
 *
 * "Seats defined" = number of child rows at the next tier level under the given unit.
 * "Seats filled"  = number of active employees placed at that unit.
 *
 * For the AD level (sub_section_2) each row IS one seat, so seats = 1 and filled = employee count on that unit.
 * For DD level (sub_section_1) seats = count of AD rows under that DD.
 * For Director (section) seats = count of DD rows under that Director, etc.
 */
final class HrmsSeatCapacityService
{
    /**
     * Count how many employees are currently placed at the given org unit (tier ID).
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

        return HrmsEmployee::query()
            ->where($field, $unitId)
            ->when($excludeEmployeeId, fn ($q) => $q->where('id', '!=', $excludeEmployeeId))
            ->count();
    }

    /**
     * Count sanctioned seats (org unit rows) at a given level for a given parent unit ID.
     *
     * For sub_section_2 (AD post) there is no child tier — the post itself is the seat.
     * So sanctioned seats = 1.
     *
     * For sub_section_1 (DD) sanctioned seats = number of AD rows under this DD.
     * For section (Director) sanctioned seats = number of DD rows under this Director.
     * For wing sanctioned seats = number of Director rows under this Wing.
     */
    public static function sanctionedSeatsAt(string $level, int $unitId): int
    {
        return match ($level) {
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => 1,
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrgSection2::where('section1Id', $unitId)->count(),
            HrmsOrganogram::LEVEL_SECTION => HrmsOrgSection1::where('sectionId', $unitId)->count(),
            HrmsOrganogram::LEVEL_WING => HrmsOrgSection::where('wingId', $unitId)->count(),
            default => 0,
        };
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

        // For HQ post roles resolved via navttc keys, we must map the name to a tier ID.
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

        // For non-HQ roles use the already-resolved orgSubSection* IDs directly.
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
    public static function optionSuffix(string $level, int $unitId): string
    {
        $sanctioned = self::sanctionedSeatsAt($level, $unitId);

        if ($sanctioned <= 0) {
            return '';
        }

        $available = self::availableSeatsAt($level, $unitId);

        return $available <= 0 ? ' (Full)' : ' ('.$available.' available)';
    }
}
