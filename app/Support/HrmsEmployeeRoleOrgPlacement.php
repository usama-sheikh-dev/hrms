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
        HrmsNavttcRoleLevels::ROLE_ASSISTANT => HrmsOrganogram::LEVEL_SECTION,
        HrmsNavttcRoleLevels::ROLE_EMPLOYEE => HrmsOrganogram::LEVEL_SECTION,
    ];

    /** @var array<string, array{visible: list<string>, required: list<string>, hint: string}> */
    private const ROLE_CONFIG = [
        HrmsNavttcRoleLevels::ROLE_CHAIRMAN => [
            'visible' => [HrmsOrganogram::LEVEL_HEAD],
            'required' => [HrmsOrganogram::LEVEL_HEAD],
            'hint' => 'Chairman — Head Office only (Executive Director node).',
        ],
        HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR => [
            'visible' => [HrmsOrganogram::LEVEL_HEAD],
            'required' => [HrmsOrganogram::LEVEL_HEAD],
            'hint' => 'Executive Director — confirm Head only. Wings are below the ED in the hierarchy.',
        ],
        HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => [
            'visible' => [HrmsOrganogram::LEVEL_HEAD, HrmsOrganogram::LEVEL_WING],
            'required' => [HrmsOrganogram::LEVEL_HEAD, HrmsOrganogram::LEVEL_WING],
            'hint' => 'Director General — select the HQ wing (DG post).',
        ],
        HrmsNavttcRoleLevels::ROLE_DIRECTOR => [
            'visible' => [HrmsOrganogram::LEVEL_WING, HrmsOrganogram::LEVEL_SECTION],
            'required' => [HrmsOrganogram::LEVEL_HEAD, HrmsOrganogram::LEVEL_WING, HrmsOrganogram::LEVEL_SECTION],
            'hint' => 'Director — select wing, then the Director (section) under that wing.',
        ],
        HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => [
            'visible' => [HrmsOrganogram::LEVEL_WING],
            'required' => [
                HrmsOrganogram::LEVEL_HEAD,
                HrmsOrganogram::LEVEL_WING,
            ],
            'hint' => 'Deputy Director — select wing, then choose Deputy Director designation.',
        ],
        HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => [
            'visible' => [
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
            ],
            'required' => [
                HrmsOrganogram::LEVEL_HEAD,
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
            ],
            'hint' => 'Assistant Director — Wing → Section → Section 1 (DD); then choose AD designation.',
        ],
        HrmsNavttcRoleLevels::ROLE_ASSISTANT => [
            'visible' => HrmsEmployeeOrgPlacement::LEVEL_ORDER,
            'required' => [
                HrmsOrganogram::LEVEL_HEAD,
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
            ],
            'hint' => 'Assistant — Wing and Section required; DD/AD units optional.',
        ],
        HrmsNavttcRoleLevels::ROLE_EMPLOYEE => [
            'visible' => [
                HrmsOrganogram::LEVEL_HEAD,
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
            ],
            'required' => [
                HrmsOrganogram::LEVEL_HEAD,
                HrmsOrganogram::LEVEL_WING,
                HrmsOrganogram::LEVEL_SECTION,
            ],
            'hint' => 'Employee — place under Wing and Section; DD unit optional.',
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

    public static function config(?string $roleCode): ?array
    {
        if (! $roleCode || ! HrmsNavttcRoleLevels::isHqHierarchy($roleCode)) {
            return null;
        }

        return self::ROLE_CONFIG[$roleCode] ?? self::ROLE_CONFIG[HrmsNavttcRoleLevels::ROLE_ASSISTANT];
    }

    public static function formHint(?string $roleCode): ?string
    {
        return self::config($roleCode)['hint'] ?? null;
    }

    public static function isLevelVisible(?string $roleCode, string $level): bool
    {
        $cfg = self::config($roleCode);
        if (! $cfg) {
            return true;
        }

        return in_array($level, $cfg['visible'], true);
    }

    public static function isLevelRequired(?string $roleCode, string $level): bool
    {
        $cfg = self::config($roleCode);
        if (! $cfg) {
            return $level !== HrmsOrganogram::LEVEL_SUB_SECTION_1
                && $level !== HrmsOrganogram::LEVEL_SUB_SECTION_2;
        }

        return in_array($level, $cfg['required'], true);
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
            \App\Models\HrmsOrgSection::class => HrmsOrganogram::LEVEL_SECTION,
            \App\Models\HrmsOrgSection1::class => HrmsOrganogram::LEVEL_SUB_SECTION_1,
            \App\Models\HrmsOrgSection2::class => HrmsOrganogram::LEVEL_SUB_SECTION_2,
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
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => $level === HrmsOrganogram::LEVEL_WING
                && (bool) preg_match('/director general|\bdg\b/', $name),
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => $level === HrmsOrganogram::LEVEL_SECTION
                && (bool) preg_match('/director/', $name)
                && ! preg_match('/deputy|assistant/', $name),
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => $level === HrmsOrganogram::LEVEL_SUB_SECTION_1
                && (bool) preg_match('/deputy director|\bdd\b/', $name),
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR => $level === HrmsOrganogram::LEVEL_SUB_SECTION_2
                && (bool) preg_match('/assistant director|\bad\b/', $name),
            default => true,
        };
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function validatePlacement(array $placement, ?string $roleCode): ?string
    {
        $cfg = self::config($roleCode);
        if (! $cfg) {
            return null;
        }

        if (blank($placement['orgHeadId'] ?? null)) {
            return 'Confirm the organizational head (Executive Director).';
        }

        foreach ($cfg['required'] as $level) {
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level];
            if (blank($placement[$field] ?? null)) {
                return match ($level) {
                    HrmsOrganogram::LEVEL_WING => 'Select a wing.',
                    HrmsOrganogram::LEVEL_SECTION => 'Select the Director (section) under that wing.',
                    HrmsOrganogram::LEVEL_SUB_SECTION_1 => 'Select Section 1 (Deputy Director) under the section.',
                    HrmsOrganogram::LEVEL_SUB_SECTION_2 => 'Select Section 2 (Assistant Director) under Section 1.',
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
            'orgWingId' => null,
            'orgSectionId' => null,
            'orgSubSection1Id' => null,
            'orgSubSection2Id' => null,
        ];
    }
}
