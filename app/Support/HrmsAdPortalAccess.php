<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * AD-I / AD-II portal access: employment-type ownership + portal rules
 * (HRMS Role-Based Access Review — client matrix).
 *
 * AD-I: Regular, Deputation, Resource Person, Contract SPPS
 * AD-II: Contract PSDP, Short Term (+ legacy contract_2 / contract codes)
 * Both (wider menus): Organization / Settings / Jobs / Knowledge Hub / Reports (view);
 *        Job Postings + Knowledge Hub — Full on own records, view others
 * AD-I: Attendance View, Leave Full (no leave approve), Hospital Registration, Deputation (Regular)
 * AD-II: Attendance Full, Leave Full (no leave approve), House Requisition, Medical Reimbursement
 * Hidden from AD-II: Hospital Registration, Deputation (Out)
 * Dashboard: AD-I employment-type scoped KPIs; AD-II broader workforce cards;
 * AD-I fills House/Medical slots with leave/headcount substitutes when those modules are N/A.
 */
final class HrmsAdPortalAccess
{
    /** @var list<string> */
    public const AD_I_EMPLOYMENT_TYPE_CODES = [
        HrmsEmployeeTypeCatalog::CODE_REGULAR,
        HrmsEmployeeTypeCatalog::CODE_DEPUTATION,
        HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON,
        HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS,
        HrmsEmployeeTypeCatalog::CODE_CONTRACT_1_LEGACY,
    ];

    /** @var list<string> */
    public const AD_II_EMPLOYMENT_TYPE_CODES = [
        HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP,
        HrmsEmployeeTypeCatalog::CODE_SHORT_TERM,
        HrmsEmployeeTypeCatalog::CODE_CONTRACT_2_LEGACY,
        HrmsEmployeeTypeCatalog::CODE_CONTRACT_LEGACY,
    ];

    public static function user(?User $user = null): ?User
    {
        return $user ?? Auth::user();
    }

    public static function isAdmin(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        $sid = Hrms::systemId();

        // Platform admin role bypasses the OPS portal allowlist.
        if ($user->hasRoleInSystem('admin', $sid)) {
            return true;
        }

        // Portal Access Manager grant role wins.
        return HrmsOpsPortalGrant::activeRoleCode($user) === 'HRMS_ADMIN';
    }

    public static function isDirector(?User $user = null): bool
    {
        $user = self::user($user);

        return $user !== null
            && HrmsOpsPortalGrant::activeRoleCode($user) === 'HRMS_DIRECTOR';
    }

    public static function isAdI(?User $user = null): bool
    {
        $user = self::user($user);

        return $user !== null
            && HrmsOpsPortalGrant::activeRoleCode($user) === 'HRMS_AD_I';
    }

    public static function isAdII(?User $user = null): bool
    {
        $user = self::user($user);

        return $user !== null
            && HrmsOpsPortalGrant::activeRoleCode($user) === 'HRMS_AD_II';
    }

    public static function isAssistantDirector(?User $user = null): bool
    {
        return self::isAdI($user) || self::isAdII($user);
    }

    /**
     * Dashboard slot map — same layout for all portals; content packs differ by role.
     *
     * @return array{
     *     employees: bool,
     *     jobs: bool,
     *     attendance: bool,
     *     leave: bool,
     *     organization: bool,
     *     houseMedical: bool,
     *     budgetColumnMode: 'house_medical'|'ad_substitutes',
     *     carouselMode: 'admin'|'ad'
     * }
     */
    public static function dashboardSections(?User $user = null): array
    {
        $user = self::user($user);
        $isAd = $user !== null && self::isAssistantDirector($user);
        $showHouseMedical = ! $isAd
            || self::canManageHouseRequisition($user)
            || self::canManageMedicalReimbursement($user);

        return [
            // Same sections visible for Admin, Director (readonly), AD-I, and AD-II.
            // Leave Trends on the dashboard uses this 'leave' flag + shared chart JS/CSS.
            'employees' => true,
            'jobs' => true,
            'attendance' => true,
            'leave' => true,
            'organization' => true,
            'houseMedical' => $showHouseMedical,
            'budgetColumnMode' => $showHouseMedical ? 'house_medical' : 'ad_substitutes',
            'carouselMode' => $isAd ? 'ad' : 'admin',
        ];
    }

    /**
     * Sidebar modules (Organization / Attendance / Leave / Jobs): driven by role permissions.
     * AD-I Attendance is View-only via seeded canCreate/Update/Delete = 0.
     */
    public static function canAccessAdminModuleNav(string $permissionCode, ?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (Hrms::isEssOnlyUser($user)) {
            return false;
        }

        return Hrms::can($user, $permissionCode, 'read');
    }

    /**
     * Settings: Administrator (full), Director + AD-I + AD-II (view via seeded permissions).
     * Portal Access Manager stays Admin-only (HRMS_USER_MANAGER).
     */
    public static function canAccessSettings(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user || Hrms::isEssOnlyUser($user)) {
            return false;
        }

        return self::isAdmin($user)
            || self::isDirector($user)
            || self::isAssistantDirector($user);
    }

    /**
     * Deputation module — Regular employees only (Admin, Director, AD-I).
     * Hidden from AD-II (Contract PSDP / Short Term ownership).
     */
    public static function canAccessDeputation(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user || Hrms::isEssOnlyUser($user)) {
            return false;
        }

        if (! Hrms::can($user, 'HRMS_EMPLOYEES', 'read')) {
            return false;
        }

        return self::canManageEmploymentTypeCode(HrmsEmployeeTypeCatalog::CODE_REGULAR, $user);
    }

    public static function canManageHouseRequisition(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (self::isAdmin($user)) {
            return true;
        }

        return Hrms::can($user, 'HRMS_HOUSE_REQUISITION', 'create')
            || Hrms::can($user, 'HRMS_HOUSE_REQUISITION', 'update');
    }

    /**
     * View House Requisition (Director read-only, ESS own, or manage roles).
     */
    public static function canViewHouseRequisition(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (self::canManageHouseRequisition($user)) {
            return true;
        }

        return Hrms::can($user, 'HRMS_HOUSE_REQUISITION', 'read');
    }

    public static function canManageMedicalReimbursement(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (self::isAdmin($user)) {
            return true;
        }

        return Hrms::can($user, 'HRMS_MEDICAL_REIMBURSEMENT', 'create')
            || Hrms::can($user, 'HRMS_MEDICAL_REIMBURSEMENT', 'update');
    }

    /**
     * View Medical Reimbursement (Director read-only, ESS own, or manage roles).
     */
    public static function canViewMedicalReimbursement(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (self::canManageMedicalReimbursement($user)) {
            return true;
        }

        return Hrms::can($user, 'HRMS_MEDICAL_REIMBURSEMENT', 'read');
    }

    /**
     * Whether the user may open House/Medical for this employee (OPS scoped or ESS own record).
     */
    public static function canAccessHouseOrMedicalForEmployee(HrmsEmployee $employee, ?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (Hrms::isEssOnlyUser($user)) {
            $ownId = HrmsLeaveAccess::authEmployeeId($user);

            return $ownId !== null && $ownId === (int) $employee->getKey();
        }

        return self::canAccessEmployee($employee, $user);
    }

    public static function canMutateHouseRequisitionForEmployee(HrmsEmployee $employee, ?User $user = null): bool
    {
        return self::canManageHouseRequisition($user)
            && self::canAccessHouseOrMedicalForEmployee($employee, $user);
    }

    public static function canMutateMedicalReimbursementForEmployee(HrmsEmployee $employee, ?User $user = null): bool
    {
        return self::canManageMedicalReimbursement($user)
            && self::canAccessHouseOrMedicalForEmployee($employee, $user);
    }

    /**
     * Hospital Registration Form — Admin and AD-I only (not AD-II / Director / ESS).
     */
    public static function canAccessHospitalRegistrationForm(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        return self::isAdmin($user) || self::isAdI($user);
    }

    /**
     * Job Postings / Knowledge Hub: AD portals Full on own records, view-only on others.
     * Admin may mutate any; Director and other roles follow CRUD flags alone.
     */
    public static function canMutateOwnedRecord(?User $user, ?int $ownerLoginId): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (self::isAdmin($user)) {
            return true;
        }

        if (! self::isAssistantDirector($user)) {
            return true;
        }

        $loginId = (int) $user->getAuthIdentifier();

        return $loginId > 0 && $ownerLoginId !== null && $loginId === (int) $ownerLoginId;
    }

    /**
     * @return list<string>|null null = no employment-type restriction
     */
    public static function managedEmploymentTypeCodes(?User $user = null): ?array
    {
        $user = self::user($user);
        if (! $user || self::isAdmin($user) || self::isDirector($user)) {
            return null;
        }

        if (self::isAdI($user) && self::isAdII($user)) {
            return array_values(array_unique([
                ...self::AD_I_EMPLOYMENT_TYPE_CODES,
                ...self::AD_II_EMPLOYMENT_TYPE_CODES,
            ]));
        }

        if (self::isAdI($user)) {
            return self::AD_I_EMPLOYMENT_TYPE_CODES;
        }

        if (self::isAdII($user)) {
            return self::AD_II_EMPLOYMENT_TYPE_CODES;
        }

        return null;
    }

    public static function canManageEmploymentTypeCode(?string $code, ?User $user = null): bool
    {
        $allowed = self::managedEmploymentTypeCodes($user);
        if ($allowed === null) {
            return true;
        }

        $code = HrmsEmployeeTypeCatalog::canonicalizeCode($code) ?? $code;

        return filled($code) && in_array($code, $allowed, true);
    }

    public static function canManageEmployeeTypeId(mixed $employeeTypeId, ?User $user = null): bool
    {
        if (! filled($employeeTypeId)) {
            return self::managedEmploymentTypeCodes($user) === null;
        }

        $code = HrmsEmployeeType::query()->whereKey((int) $employeeTypeId)->value('code');

        return self::canManageEmploymentTypeCode(is_string($code) ? $code : null, $user);
    }

    /**
     * Auth user's linked HRMS employee id (for hierarchy root).
     */
    public static function authEmployeeId(?User $user = null): ?int
    {
        $user = self::user($user);
        if (! $user) {
            return null;
        }

        $id = HrmsEmployee::query()
            ->where('uid', (int) $user->getAuthIdentifier())
            ->where('isActive', true)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Legacy managerId hierarchy removed — AD scope is employment-type only.
     *
     * @return list<int>|null null = unrestricted
     */
    public static function hierarchyEmployeeIds(?User $user = null): ?array
    {
        $user = self::user($user);
        if (! $user || self::isAdmin($user) || self::isDirector($user)) {
            return null;
        }

        if (! self::isAssistantDirector($user)) {
            return null;
        }

        // No reporting-manager tree in current HRMS; do not restrict by managerId.
        return null;
    }

    /**
     * Apply AD employment-type + hierarchy scope to an employees query (list / CRUD / reports).
     */
    public static function constrainEmployeesQuery(Builder $query, ?User $user = null): Builder
    {
        $user = self::user($user);
        $typeCodes = self::managedEmploymentTypeCodes($user);

        if ($typeCodes !== null) {
            $query->whereHas(
                'employeeType',
                fn (Builder $q) => $q->whereIn('hrms_employee_types.code', $typeCodes),
            );
        }

        return self::constrainEmployeesQueryByHierarchy($query, $user);
    }

    /**
     * House / Medical Employee Records lists.
     *
     * AD portals: same employment-type ownership as Employee (AD-II → PSDP / Short Term).
     * Admin / Director: Regular, Deputation, and AD-II workforce types.
     *
     * @param  Builder<\App\Models\HrmsEmployee>  $query
     */
    public static function constrainEmployeesQueryForHouseOrMedical(
        Builder $query,
        ?string $module = null,
        ?User $user = null,
    ): Builder {
        $user = self::user($user);
        $managed = self::managedEmploymentTypeCodes($user);

        if ($managed !== null) {
            return self::constrainEmployeesQuery($query, $user);
        }

        $codes = array_values(array_unique([
            HrmsEmployeeTypeCatalog::CODE_REGULAR,
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION,
            ...self::AD_II_EMPLOYMENT_TYPE_CODES,
        ]));

        $query->whereHas(
            'employeeType',
            fn (Builder $q) => $q->whereIn('hrms_employee_types.code', $codes),
        );

        return $query;
    }

    /**
     * Hierarchy-only scope (no employment-type filter). Prefer {@see constrainEmployeesQuery()} for AD portals.
     */
    public static function constrainEmployeesQueryByHierarchy(Builder $query, ?User $user = null): Builder
    {
        $hierarchyIds = self::hierarchyEmployeeIds($user);
        if ($hierarchyIds !== null) {
            if ($hierarchyIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn($query->getModel()->getTable().'.id', $hierarchyIds);
            }
        }

        return $query;
    }

    /**
     * Whether dashboard KPIs should apply AD portal employee constraints without plucking IDs.
     * AD-II mirrors Admin (false). AD-I stays employment-type scoped (true).
     */
    public static function dashboardUsesPortalEmployeeScope(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user || ! self::isAssistantDirector($user)) {
            return false;
        }

        // AD-II Leave/Attendance are workforce-wide — dashboard KPIs match Admin breadth.
        if (self::isAdII($user) && ! self::isAdI($user)) {
            return false;
        }

        return true;
    }

    /**
     * Employee ids for dashboard workforce cards (Employees, Gender, By Type, Leave/Attendance trends).
     * AD-II mirrors Admin (null = unrestricted). AD-I stays employment-type scoped.
     *
     * Prefer {@see dashboardUsesPortalEmployeeScope()} + {@see HrmsDashboardMetrics::usingPortalEmployeeScope()}
     * on the Dashboard so large ID arrays are never materialized.
     *
     * @return list<int>|null null = unrestricted
     */
    public static function scopedEmployeeIdsForDashboard(?User $user = null): ?array
    {
        if (! self::dashboardUsesPortalEmployeeScope($user)) {
            return null;
        }

        $ids = HrmsEmployee::query();
        self::constrainEmployeesQuery($ids, $user);

        return $ids->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    /**
     * Employee ids visible on reports for the current portal (employment type + hierarchy).
     *
     * @return list<int>|null null = unrestricted
     */
    public static function scopedEmployeeIdsForReports(?User $user = null): ?array
    {
        $user = self::user($user);
        if (! $user || ! self::isAssistantDirector($user)) {
            return null;
        }

        $ids = HrmsEmployee::query();
        self::constrainEmployeesQuery($ids, $user);

        return $ids->pluck('id')->map(fn ($id): int => (int) $id)->all();
    }

    public static function canAccessEmployee(?HrmsEmployee $employee, ?User $user = null): bool
    {
        if (! $employee) {
            return false;
        }

        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (self::isAdmin($user) || self::isDirector($user)) {
            return true;
        }

        if (! self::isAssistantDirector($user)) {
            return true;
        }

        $code = $employee->employeeType?->code
            ?? HrmsEmployeeType::query()->whereKey((int) $employee->employeeTypeId)->value('code');

        if (! self::canManageEmploymentTypeCode(is_string($code) ? $code : null, $user)) {
            return false;
        }

        $hierarchyIds = self::hierarchyEmployeeIds($user);
        if ($hierarchyIds === null) {
            return true;
        }

        return in_array((int) $employee->getKey(), $hierarchyIds, true);
    }

    /**
     * @return array<int, string> id => name for Type of Employment selects
     */
    public static function employmentTypeSelectOptions(?User $user = null): array
    {
        $allowed = self::managedEmploymentTypeCodes($user);

        return once(function () use ($allowed): array {
            $query = HrmsEmployeeType::query()->active()->listed()->orderBy('sortOrder')->orderBy('name');

            if ($allowed !== null) {
                $query->whereIn('code', $allowed);
            }

            return $query
                ->pluck('name', 'id')
                ->mapWithKeys(fn ($name, $id): array => [(int) $id => (string) $name])
                ->all();
        });
    }
}
