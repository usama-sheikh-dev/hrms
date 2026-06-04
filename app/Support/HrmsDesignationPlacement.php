<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;

final class HrmsDesignationPlacement
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeForSave(array $data): array
    {
        return HrmsEmployeeOrgPlacement::normalizeForSave($data);
    }

    /**
     * @return array<string, mixed>
     */
    public static function fromRecord(HrmsDesignation $designation): array
    {
        return [
            'orgHeadId' => $designation->orgHeadId,
            'orgWingId' => $designation->orgWingId,
            'orgSectionId' => $designation->orgSectionId,
            'orgSubSection1Id' => $designation->orgSubSection1Id,
            'orgSubSection2Id' => $designation->orgSubSection2Id,
        ];
    }

    public static function hasStoredPlacement(HrmsDesignation $designation): bool
    {
        return filled($designation->orgWingId)
            || filled($designation->orgSectionId)
            || filled($designation->orgSubSection1Id)
            || filled($designation->orgSubSection2Id);
    }

    public static function treeLabel(HrmsDesignation $designation): string
    {
        if (! self::hasStoredPlacement($designation)) {
            return '';
        }

        $path = HrmsEmployeeOrgPlacement::formatPlacementPath(
            $designation->orgHeadId ? (int) $designation->orgHeadId : null,
            $designation->orgWingId ? (int) $designation->orgWingId : null,
            $designation->orgSectionId ? (int) $designation->orgSectionId : null,
            $designation->orgSubSection1Id ? (int) $designation->orgSubSection1Id : null,
            $designation->orgSubSection2Id ? (int) $designation->orgSubSection2Id : null,
        );

        return $path !== '' ? $path : '';
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function matchesEmployeePlacement(
        HrmsDesignation $designation,
        array $placement,
        ?string $employeeRoleCode,
    ): bool {
        if (! self::hasStoredPlacement($designation)) {
            return true;
        }

        if (filled($designation->roleLevelCode) && filled($employeeRoleCode)
            && $designation->roleLevelCode !== $employeeRoleCode) {
            return false;
        }

        foreach (HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL as $field) {
            $stored = $designation->{$field} ?? null;
            if (! filled($stored)) {
                continue;
            }
            $picked = $placement[$field] ?? null;
            if (! filled($picked) || (int) $stored !== (int) $picked) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{level: string, label: string, value: string}>
     */
    public static function mappingSteps(HrmsDesignation $designation): array
    {
        $roleCode = $designation->roleLevelCode
            ?? self::inferRoleCodeFromName((string) $designation->name);

        $steps = [];
        $labels = [
            HrmsOrganogram::LEVEL_HEAD => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD] ?? 'Head',
            HrmsOrganogram::LEVEL_WING => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING] ?? 'Wing',
            HrmsOrganogram::LEVEL_SECTION => 'Director (section)',
            HrmsOrganogram::LEVEL_SUB_SECTION_1 => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1] ?? 'Section 1',
            HrmsOrganogram::LEVEL_SUB_SECTION_2 => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_2] ?? 'Section 2',
        ];

        foreach (HrmsEmployeeOrgPlacement::LEVEL_ORDER as $level) {
            if ($roleCode && ! HrmsEmployeeRoleOrgPlacement::isLevelVisible($roleCode, $level)) {
                continue;
            }
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$level];
            $id = $designation->{$field} ?? null;
            if (! filled($id)) {
                continue;
            }
            $name = self::tierNameForLevel($level, (int) $id);
            if ($name === null) {
                continue;
            }
            $steps[] = [
                'level' => $level,
                'label' => $labels[$level] ?? $level,
                'value' => $name,
            ];
        }

        return $steps;
    }

    private static function tierNameForLevel(string $level, int $id): ?string
    {
        if (HrmsOrganogram::usesTierTables()) {
            return match ($level) {
                HrmsOrganogram::LEVEL_HEAD => \App\Models\HrmsOrgHead::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_WING => \App\Models\HrmsOrgWing::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_SECTION => \App\Models\HrmsOrgSection::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_SUB_SECTION_1 => \App\Models\HrmsOrgSection1::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_SUB_SECTION_2 => \App\Models\HrmsOrgSection2::query()->whereKey($id)->value('name'),
                default => null,
            };
        }

        return \App\Models\HrmsOrgUnit::query()->whereKey($id)->value('name');
    }

    public static function inferRoleCodeFromName(string $designationName): ?string
    {
        foreach (HrmsNavttcRoleLevels::HQ_HIERARCHY_CODES as $roleCode) {
            if (HrmsNavttcRoleLevels::designationTitleMatchesRole($designationName, $roleCode)) {
                return $roleCode;
            }
        }

        return null;
    }
}
