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
    public static function prepareFormDataForSave(array $data): array
    {
        if (NavttcHqHierarchy::isHqPostRole($data['roleLevelCode'] ?? null)) {
            $data = NavttcHqHierarchyMapper::applyToEmployeeData($data);
            unset($data['designationId'], $data['hqDesignationLabel']);
        }

        return self::normalizeForSave($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{field: string, message: string}|null
     */
    public static function validateHierarchy(array $data): ?array
    {
        $roleCode = $data['roleLevelCode'] ?? null;
        $officeScope = $data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;

        if (NavttcHqHierarchy::isHqPostRole($roleCode)) {
            if (HrmsOfficeScope::isHeadOfficeLike(is_string($officeScope) ? $officeScope : null)) {
                $message = NavttcHqHierarchy::validateSelection(
                    is_string($roleCode) ? $roleCode : null,
                    $data['navttcWing'] ?? null,
                    $data['navttcDirector'] ?? null,
                    $data['navttcDd'] ?? null,
                    $data['navttcAdPost'] ?? null,
                );

                if ($message) {
                    return ['field' => 'navttcWing', 'message' => $message];
                }

                return null;
            }

            $placement = self::placementFromFormData($data);
            $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
                $placement,
                is_string($roleCode) ? $roleCode : null,
                is_string($officeScope) ? $officeScope : null,
            );

            if ($message) {
                return ['field' => 'orgWingId', 'message' => $message];
            }

            return null;
        }

        $placement = self::placementFromFormData($data);

        $message = HrmsEmployeeRoleOrgPlacement::validateScopedPlacement(
            $placement,
            is_string($roleCode) ? $roleCode : null,
            is_string($officeScope) ? $officeScope : null,
        );
        if ($message) {
            return ['field' => 'orgWingId', 'message' => $message];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function hydrateHierarchyFormData(array $data): array
    {
        $roleCode = $data['roleLevelCode'] ?? null;

        if (HrmsOrganogram::usesTierTables()) {
            $data = HrmsOrganogramTierBridge::enrichPlacementFromTierIds($data);
        }

        $data = NavttcHqHierarchyMapper::fillOfficeScopeKeys($data);

        if (NavttcHqHierarchy::isHqPostRole($roleCode)
            && HrmsOfficeScope::isHeadOfficeLike($data['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE)) {
            return array_merge(
                $data,
                NavttcHqHierarchyMapper::hierarchyKeysFromEmployee(
                    is_string($roleCode) ? $roleCode : null,
                    isset($data['orgWingId']) ? (int) $data['orgWingId'] : null,
                    isset($data['orgSectionId']) ? (int) $data['orgSectionId'] : null,
                    isset($data['orgSubSection1Id']) ? (int) $data['orgSubSection1Id'] : null,
                    isset($data['orgSubSection2Id']) ? (int) $data['orgSubSection2Id'] : null,
                ),
            );
        }

        $data['orgHeadId'] = $data['orgHeadId'] ?? HrmsOrganogram::headUnitId();

        return $data;
    }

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
            'orgRegionalOfficeId' => $designation->orgRegionalOfficeId,
            'orgSubOfficeId' => $designation->orgSubOfficeId,
            'orgWingId' => $designation->orgWingId,
            'orgSectionId' => $designation->orgSectionId,
            'orgSubSection1Id' => $designation->orgSubSection1Id,
            'orgSubSection2Id' => $designation->orgSubSection2Id,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function placementFromFormData(array $data): array
    {
        return [
            'orgHeadId' => $data['orgHeadId'] ?? null,
            'orgRegionalOfficeId' => $data['orgRegionalOfficeId'] ?? null,
            'orgSubOfficeId' => $data['orgSubOfficeId'] ?? null,
            'orgWingId' => $data['orgWingId'] ?? null,
            'orgSectionId' => $data['orgSectionId'] ?? null,
            'orgSubSection1Id' => $data['orgSubSection1Id'] ?? null,
            'orgSubSection2Id' => $data['orgSubSection2Id'] ?? null,
        ];
    }

    public static function hasStoredPlacement(HrmsDesignation $designation): bool
    {
        return filled($designation->orgRegionalOfficeId)
            || filled($designation->orgSubOfficeId)
            || filled($designation->orgWingId)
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
            $designation->orgRegionalOfficeId ? (int) $designation->orgRegionalOfficeId : null,
            $designation->orgSubOfficeId ? (int) $designation->orgSubOfficeId : null,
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
            && ! self::roleCodesCompatible($designation->roleLevelCode, $employeeRoleCode)) {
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
            HrmsOrganogram::LEVEL_REGIONAL_OFFICE => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? 'Regional Office',
            HrmsOrganogram::LEVEL_SUB_OFFICE => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE] ?? 'Sub Office',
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

    public static function roleCodesCompatible(?string $designationRoleCode, ?string $employeeRoleCode): bool
    {
        if ($designationRoleCode === $employeeRoleCode) {
            return true;
        }

        $adPostRoles = [
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT,
        ];

        return in_array($designationRoleCode, $adPostRoles, true)
            && in_array($employeeRoleCode, $adPostRoles, true);
    }

    private static function tierNameForLevel(string $level, int $id): ?string
    {
        if (HrmsOrganogram::usesTierTables()) {
            return match ($level) {
                HrmsOrganogram::LEVEL_HEAD => \App\Models\HrmsOrgHead::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_REGIONAL_OFFICE => \App\Models\HrmsOrgRegionalOffice::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_SUB_OFFICE => \App\Models\HrmsOrgSubOffice::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_WING => \App\Models\HrmsOrgWing::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_SECTION => \App\Models\HrmsOrgDirector::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_SUB_SECTION_1 => \App\Models\HrmsOrgDeputyDirector::query()->whereKey($id)->value('name'),
                HrmsOrganogram::LEVEL_SUB_SECTION_2 => \App\Models\HrmsOrgAssistantDirector::query()->whereKey($id)->value('name'),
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
