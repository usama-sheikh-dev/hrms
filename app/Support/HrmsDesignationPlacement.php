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
                    isset($data['directorId']) ? (int) $data['directorId'] : null,
                    isset($data['deputyDirectorId']) ? (int) $data['deputyDirectorId'] : null,
                    isset($data['assistantDirectorId']) ? (int) $data['assistantDirectorId'] : null,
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
     * Designations no longer store organogram placement (employees/posts do).
     *
     * @return array<string, mixed>
     */
    public static function fromRecord(HrmsDesignation $designation): array
    {
        return [];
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
            'directorId' => $data['directorId'] ?? null,
            'deputyDirectorId' => $data['deputyDirectorId'] ?? null,
            'assistantDirectorId' => $data['assistantDirectorId'] ?? null,
        ];
    }

    public static function hasStoredPlacement(HrmsDesignation $designation): bool
    {
        return false;
    }

    public static function treeLabel(HrmsDesignation $designation): string
    {
        return '';
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    public static function matchesEmployeePlacement(
        HrmsDesignation $designation,
        array $placement,
        ?string $employeeRoleCode,
    ): bool {
        return true;
    }

    /**
     * @return list<array{level: string, label: string, value: string}>
     */
    public static function mappingSteps(HrmsDesignation $designation): array
    {
        return [];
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
