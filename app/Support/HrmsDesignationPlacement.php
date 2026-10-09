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

    /**
     * Org Type on the designation is the source of truth for HQ organogram seats
     * (Regular BPS ≥ 17 with Head / DG / Director / DD / AD).
     * Without Org Type the designation does not occupy an HQ seat.
     */
    public static function occupiesHqOrganogramSeat(?HrmsDesignation $designation): bool
    {
        return self::roleCodeFromOrgType($designation) !== null;
    }

    /**
     * Resolve employee roleLevelCode from designation Org Type (preferred).
     * Falls back to ROLE_EMPLOYEE when the designation has no HQ Org Type.
     */
    public static function roleLevelCodeForDesignation(?HrmsDesignation $designation): ?string
    {
        if (! $designation) {
            return null;
        }

        $fromOrgType = self::roleCodeFromOrgType($designation);
        if ($fromOrgType !== null) {
            return HrmsNavttcRoleLevels::normalizeEmployeeFormRole($fromOrgType);
        }

        return HrmsNavttcRoleLevels::ROLE_EMPLOYEE;
    }

    /**
     * Map designation.orgTypeId → NAVTTC role code used by existing placement/capacity code.
     * Head: Chairman vs Executive Director distinguished by designation name when needed.
     */
    public static function roleCodeFromOrgType(?HrmsDesignation $designation): ?string
    {
        if (! $designation || ! filled($designation->orgTypeId)) {
            return null;
        }

        $orgTypeName = $designation->relationLoaded('orgType')
            ? ($designation->orgType?->name)
            : \App\Models\HrmsOrgType::query()->whereKey((int) $designation->orgTypeId)->value('name');

        if (! is_string($orgTypeName) || $orgTypeName === '') {
            return null;
        }

        return match ($orgTypeName) {
            \App\Models\HrmsOrgType::NAME_HEAD => self::headRoleCodeFromDesignationName((string) $designation->name),
            \App\Models\HrmsOrgType::NAME_DIRECTOR_GENERAL_WING => HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
            \App\Models\HrmsOrgType::NAME_DIRECTOR => HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            \App\Models\HrmsOrgType::NAME_DEPUTY_DIRECTOR => HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            \App\Models\HrmsOrgType::NAME_ASSISTANT_DIRECTOR => HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            default => null,
        };
    }

    private static function headRoleCodeFromDesignationName(string $name): string
    {
        $t = strtolower(trim($name));

        if ($t !== '' && (bool) preg_match('/chairman/', $t)) {
            return HrmsNavttcRoleLevels::ROLE_CHAIRMAN;
        }

        return HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR;
    }

    /**
     * Org type catalog name(s) that correspond to a role code.
     *
     * @return list<string>
     */
    public static function orgTypeNamesForRoleCode(string $roleCode): array
    {
        return match ($roleCode) {
            HrmsNavttcRoleLevels::ROLE_CHAIRMAN,
            HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR => [\App\Models\HrmsOrgType::NAME_HEAD],
            HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL => [\App\Models\HrmsOrgType::NAME_DIRECTOR_GENERAL_WING],
            HrmsNavttcRoleLevels::ROLE_DIRECTOR => [\App\Models\HrmsOrgType::NAME_DIRECTOR],
            HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR => [\App\Models\HrmsOrgType::NAME_DEPUTY_DIRECTOR],
            HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            HrmsNavttcRoleLevels::ROLE_ASSISTANT => [\App\Models\HrmsOrgType::NAME_ASSISTANT_DIRECTOR],
            default => [],
        };
    }

    /**
     * @param  list<string>  $roleCodes
     * @return list<int>
     */
    public static function orgTypeIdsForRoleCodes(array $roleCodes): array
    {
        $names = [];
        foreach ($roleCodes as $code) {
            if (! is_string($code) || $code === '') {
                continue;
            }
            foreach (self::orgTypeNamesForRoleCode($code) as $name) {
                $names[$name] = true;
            }
        }

        if ($names === []) {
            return [];
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('hrms_org_types')) {
            return [];
        }

        return \App\Models\HrmsOrgType::query()
            ->whereIn('name', array_keys($names))
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $roleCodes
     */
    public static function includesNonHqRoleCodes(array $roleCodes): bool
    {
        return in_array(HrmsNavttcRoleLevels::ROLE_EMPLOYEE, $roleCodes, true);
    }

    /**
     * Constrain an employee query by designation Org Type (replaces whereIn roleLevelCode).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\HrmsEmployee>  $query
     * @param  list<string>  $roleCodes
     */
    public static function constrainEmployeesByRoleCodes($query, array $roleCodes): void
    {
        $orgTypeIds = self::orgTypeIdsForRoleCodes($roleCodes);
        $includeNonHq = self::includesNonHqRoleCodes($roleCodes);

        if ($orgTypeIds === [] && ! $includeNonHq) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where(function ($outer) use ($orgTypeIds, $includeNonHq): void {
            if ($orgTypeIds !== []) {
                $outer->whereHas('designation', function ($designationQuery) use ($orgTypeIds): void {
                    $designationQuery->whereIn('orgTypeId', $orgTypeIds);
                });
            }

            if ($includeNonHq) {
                $method = $orgTypeIds !== [] ? 'orWhere' : 'where';
                $outer->{$method}(function ($inner): void {
                    $inner->whereNull('designationId')
                        ->orWhereHas('designation', function ($designationQuery): void {
                            $designationQuery->whereNull('orgTypeId');
                        });
                });
            }
        });
    }

    /**
     * Raw-query helper when joining hrms_employees as alias (e.g. e).
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  list<string>  $roleCodes
     */
    public static function constrainEmployeesTableByRoleCodes($query, array $roleCodes, string $employeeAlias = 'e'): void
    {
        $orgTypeIds = self::orgTypeIdsForRoleCodes($roleCodes);
        $includeNonHq = self::includesNonHqRoleCodes($roleCodes);
        $designationTable = 'hrms_designations';

        if ($orgTypeIds === [] && ! $includeNonHq) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where(function ($outer) use ($orgTypeIds, $includeNonHq, $employeeAlias, $designationTable): void {
            if ($orgTypeIds !== []) {
                $outer->whereIn($employeeAlias.'.designationId', function ($sub) use ($orgTypeIds, $designationTable): void {
                    $sub->select('id')
                        ->from($designationTable)
                        ->whereIn('orgTypeId', $orgTypeIds);
                });
            }

            if ($includeNonHq) {
                $method = $orgTypeIds !== [] ? 'orWhere' : 'where';
                $outer->{$method}(function ($inner) use ($employeeAlias, $designationTable): void {
                    $inner->whereNull($employeeAlias.'.designationId')
                        ->orWhereIn($employeeAlias.'.designationId', function ($sub) use ($designationTable): void {
                            $sub->select('id')
                                ->from($designationTable)
                                ->whereNull('orgTypeId');
                        });
                });
            }
        });
    }

    /**
     * Map role code → orgTypeId for designation writes.
     */
    public static function orgTypeIdForRoleCode(?string $roleCode): ?int
    {
        if (! filled($roleCode)) {
            return null;
        }

        $ids = self::orgTypeIdsForRoleCodes([(string) $roleCode]);

        return $ids[0] ?? null;
    }
}
