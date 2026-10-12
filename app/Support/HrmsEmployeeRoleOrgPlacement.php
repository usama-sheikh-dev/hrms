<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsOrgUnit;

final class HrmsEmployeeRoleOrgPlacement
{
    /** @var array<string, string> */
    public const TARGET_LEVEL = [
        HrmsNavttcRoleLevels::ROLE_CHAIRMAN => HrmsOrganogram::LEVEL_HEAD,
        HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR => HrmsOrganogram::LEVEL_HEAD,
        HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => HrmsOrganogram::LEVEL_WING,
        HrmsNavttcRoleLevels::ROLE_DIRECTOR => HrmsOrganogram::LEVEL_SECTION,
        HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => HrmsOrganogram::LEVEL_SUB_SECTION_2,
        HrmsNavttcRoleLevels::ROLE_ASSISTANT => HrmsOrganogram::LEVEL_SUB_SECTION_2,
        HrmsNavttcRoleLevels::ROLE_EMPLOYEE => HrmsOrganogram::LEVEL_SECTION,
    ];

    /** @var array<string, array{hint: string}> */
    private const ROLE_HINTS = [
        HrmsNavttcRoleLevels::ROLE_CHAIRMAN => [
            'hint' => 'Chairman — Head Office only (Executive Director node).',
        ],
        HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR => [
            'hint' => 'Executive Director — confirm Head only. Wings are below the ED in the hierarchy.',
        ],
        HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => [
            'hint' => 'Director General — select the HQ wing (DG post).',
        ],
        HrmsNavttcRoleLevels::ROLE_DIRECTOR => [
            'hint' => 'Director — select wing, then pick the Director post under that wing.',
        ],
        HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => [
            'hint' => 'Deputy Director — select wing, then Director. Pick the DD post in Designation. Reports to that Director.',
        ],
        HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => [
            'hint' => 'Assistant Director — wing → Director → Deputy Director post, then pick AD designation. Reports to that DD.',
        ],
        HrmsNavttcRoleLevels::ROLE_ASSISTANT => [
            'hint' => 'Assistant / AD post — select wing → Director → Deputy Director (e.g. DD IC under Director IC), then pick the post.',
        ],
        HrmsNavttcRoleLevels::ROLE_EMPLOYEE => [
            'hint' => 'Employee role does not require organogram mapping.',
        ],
    ];

    /** @var array<string, string> */
    private const FILTER_ROLE_BY_LEVEL = [
        HrmsOrganogram::LEVEL_HEAD => HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
        HrmsOrganogram::LEVEL_WING => HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
        HrmsOrganogram::LEVEL_SECTION => HrmsNavttcRoleLevels::ROLE_DIRECTOR,
        HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
        HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
    ];

    /**
     * Organogram dropdown levels shown for a role: all ancestors of the role's post level (not the post itself).
     *
     * @return list<string>
     */
    public static function placementLevelsForRole(?string $roleCode): array
    {
        if ($roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT
            || $roleCode === HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR) {
            return self::placementLevelsForAssistantDirector();
        }

        if ($roleCode === HrmsNavttcRoleLevels::ROLE_EMPLOYEE) {
            return [];
        }

        $targetLevel = self::TARGET_LEVEL[$roleCode] ?? null;
        if (! $targetLevel) {
            return HrmsEmployeeOrgPlacement::LEVEL_ORDER;
        }

        $levels = [HrmsOrganogram::LEVEL_HEAD];
        $current = $targetLevel;

        while (($parent = HrmsOrganogram::parentLevelFor($current)) !== null) {
            $levels[] = $parent;
            $current = $parent;
        }

        return $levels;
    }

    /**
     * Posting cascade (Wing → Section → DD → AD), including the role's own organogram seat.
     * Catalog designation is the job title; the org-unit row at the target level is the seat to occupy.
     * DG → wing; Director → wing+section; DD → wing+section+ss1; AD → wing+section+ss1+ss2.
     *
     * @return list<string>
     */
    public static function postingCascadeLevelsForRole(?string $roleCode): array
    {
        $full = [
            HrmsOrganogram::LEVEL_WING,
            HrmsOrganogram::LEVEL_SECTION,
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ];

        // Hide cascade until a designation/role is chosen (avoids showing every tier up front).
        if (! filled($roleCode) || $roleCode === HrmsNavttcRoleLevels::ROLE_EMPLOYEE) {
            return [];
        }

        if (
            $roleCode === HrmsNavttcRoleLevels::ROLE_CHAIRMAN
            || $roleCode === HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR
        ) {
            return [];
        }

        $targetLevel = self::TARGET_LEVEL[$roleCode] ?? HrmsOrganogram::LEVEL_SUB_SECTION_2;
        $levels = [];

        foreach ($full as $level) {
            $levels[] = $level;
            if ($level === $targetLevel) {
                break;
            }
        }

        return $levels;
    }

    /**
     * Organogram level whose seat the employee occupies for this role (null when N/A).
     */
    public static function targetLevelForRole(?string $roleCode): ?string
    {
        if (! filled($roleCode) || $roleCode === HrmsNavttcRoleLevels::ROLE_EMPLOYEE) {
            return null;
        }

        return self::TARGET_LEVEL[$roleCode] ?? null;
    }

    public static function isPostingLevelVisible(?string $roleCode, string $level): bool
    {
        return in_array($level, self::postingCascadeLevelsForRole($roleCode), true);
    }

    /**
     * @return list<string>
     */
    private static function placementLevelsForAssistantDirector(): array
    {
        $levels = [HrmsOrganogram::LEVEL_HEAD];
        $current = HrmsOrganogram::LEVEL_SUB_SECTION_2;

        while (($parent = HrmsOrganogram::parentLevelFor($current)) !== null) {
            $levels[] = $parent;
            $current = $parent;
        }

        return $levels;
    }

    public static function formHint(?string $roleCode): ?string
    {
        return self::ROLE_HINTS[$roleCode]['hint'] ?? null;
    }

    public static function isLevelVisible(?string $roleCode, string $level): bool
    {
        if (! $roleCode) {
            return true;
        }

        return in_array($level, self::placementLevelsForRole($roleCode), true);
    }

    public static function isLevelRequired(?string $roleCode, string $level): bool
    {
        return self::isLevelVisible($roleCode, $level);
    }

    public static function filterRoleForLevel(string $level, ?string $employeeRoleCode): ?string
    {
        if (! $employeeRoleCode) {
            return null;
        }
        if ((self::TARGET_LEVEL[$employeeRoleCode] ?? null) === $level) {
            return $employeeRoleCode;
        }

        return self::FILTER_ROLE_BY_LEVEL[$level] ?? null;
    }

    public static function nodeMatchesRole(HrmsOrgUnit $unit, ?string $filterRoleCode): bool
    {
        return self::nameMatchesRoleFilter($unit->name, $unit->level, $filterRoleCode);
    }

    public static function nodeMatchesRoleTier(object $unit, ?string $filterRoleCode): bool
    {
        $level = match ($unit::class) {
            \App\Models\HrmsOrgHead::class => HrmsOrganogram::LEVEL_HEAD,
            \App\Models\HrmsOrgWing::class => HrmsOrganogram::LEVEL_WING,
            \App\Models\HrmsOrgDirector::class => HrmsOrganogram::LEVEL_SECTION,
            \App\Models\HrmsOrgDeputyDirector::class => HrmsOrganogram::LEVEL_SUB_SECTION_1,
            \App\Models\HrmsOrgAssistantDirector::class => HrmsOrganogram::LEVEL_SUB_SECTION_2,
            default => null,
        };

        return self::nameMatchesRoleFilter($unit->name ?? '', $level, $filterRoleCode);
    }

    private static function nameMatchesRoleFilter(string $name, ?string $level, ?string $filterRoleCode): bool
    {
        if (! $filterRoleCode) {
            return true;
        }

        $name = strtolower($name);

        return match ($filterRoleCode) {
            HrmsNavttcRoleLevels::ROLE_CHAIRMAN,
            HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR => $level === HrmsOrganogram::LEVEL_HEAD,
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => $level === HrmsOrganogram::LEVEL_WING,
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => $level === HrmsOrganogram::LEVEL_SECTION,
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => $level === HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => $level === HrmsOrganogram::LEVEL_SUB_SECTION_2,
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function validateScopedPlacement(
        array $placement,
        ?string $roleCode,
        ?string $officeScope = null,
    ): ?string {
        $scope = $officeScope ?? HrmsOfficeScope::HEAD_OFFICE;

        if ($scope === HrmsOfficeScope::REGIONAL_OFFICE && blank($placement['orgRegionalOfficeId'] ?? null)) {
            return 'Select a regional office.';
        }

        if ($scope === HrmsOfficeScope::SUB_OFFICE) {
            if (blank($placement['orgSubOfficeId'] ?? null)) {
                return 'Select a sub office.';
            }

            // Org-style flat SO picker: derive parent RO when the form only stores SO.
            if (blank($placement['orgRegionalOfficeId'] ?? null)) {
                $derivedRo = HrmsEmployeeOrgPlacement::regionalOfficeIdForSubOffice(
                    (int) $placement['orgSubOfficeId']
                );
                if (! $derivedRo) {
                    return 'Select a sub office.';
                }
            }
        }

        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            return self::validateHqPostTierPlacement($placement, $roleCode);
        }

        return self::validatePlacement($placement, $roleCode);
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function validateHqPostTierPlacement(array $placement, ?string $roleCode): ?string
    {
        if (blank($placement['orgHeadId'] ?? null)) {
            return 'Confirm the organizational head (Executive Director).';
        }

        foreach (self::placementLevelsForRole($roleCode) as $level) {
            if ($level === HrmsOrganogram::LEVEL_HEAD) {
                continue;
            }

            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level];
            if (blank($placement[$field] ?? null)) {
                return match ($level) {
                    HrmsOrganogram::LEVEL_WING => 'Select a Director General (wing).',
                    HrmsOrganogram::LEVEL_SECTION => 'Select the Director under that wing.',
                    HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'Select the Deputy Director post under that Director.',
                    default => 'Complete the organogram placement for this role.',
                };
            }
        }

        $targetLevel = self::TARGET_LEVEL[$roleCode] ?? null;
        if (! $targetLevel) {
            return null;
        }

        $targetField = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$targetLevel];
        if (blank($placement[$targetField] ?? null)) {
            return match ($roleCode) {
                HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => 'Select a Director General (wing).',
                HrmsNavttcRoleLevels::ROLE_DIRECTOR => 'Select the Director under that wing.',
                HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => 'Select the Deputy Director post.',
                HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
                HrmsNavttcRoleLevels::ROLE_ASSISTANT => 'Select the Assistant Director post.',
                default => 'Complete the organogram placement for this role.',
            };
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function validatePlacement(array $placement, ?string $roleCode): ?string
    {
        if (blank($placement['orgHeadId'] ?? null)) {
            return 'Confirm the organizational head (Executive Director).';
        }

        foreach (self::placementLevelsForRole($roleCode) as $level) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level];
            if (blank($placement[$field] ?? null)) {
                return match ($level) {
                    HrmsOrganogram::LEVEL_WING => 'Select a Director General (wing).',
                    HrmsOrganogram::LEVEL_SECTION => 'Select the Director under that wing.',
                    HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'Select the Deputy Director post under that Director.',
                    default => 'Complete the organogram placement for this role.',
                };
            }
        }

        return null;
    }

    public static function isPlacementComplete(array $placement, ?string $roleCode): bool
    {
        return self::validatePlacement($placement, $roleCode) === null;
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function resetPlacementForRoleChange(array $placement, ?string $roleCode): array
    {
        $headId = $placement['orgHeadId'] ?? HrmsOrganogram::headUnitId();

        return [
            'orgHeadId' => $headId,
            'orgRegionalOfficeId' => $placement['orgRegionalOfficeId'] ?? null,
            'orgSubOfficeId' => $placement['orgSubOfficeId'] ?? null,
            'orgWingId' => null,
            'directorId' => null,
            'deputyDirectorId' => null,
            'assistantDirectorId' => null,
        ];
    }
}
