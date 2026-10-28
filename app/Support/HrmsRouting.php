<?php

declare(strict_types=1);

namespace App\Support;

/**
 * HRMS URI conventions (aligned with Laravel Route::resource style):
 * - Plural, kebab-case path segments (/admin/employees, /admin/wings)
 * - Flat organogram tiers: /admin/head, /admin/deputy-directors, /admin/assistant-directors
 * - snake_case route parameter names ({section}, {sub_section}, {application})
 * - Filament named routes: filament.admin.resources.{slug}.* / filament.admin.pages.{slug-with-dots}.*
 */
final class HrmsRouting
{
    public const ADMIN_PREFIX = 'admin';

    public const API_PREFIX = 'hrms-api';

    /** Filament resource slugs (plural). */
    public const RESOURCE_WINGS = 'wings';

    public const RESOURCE_DEPUTY_DIRECTORS = 'deputy-directors';

    public const RESOURCE_ASSISTANT_DIRECTORS = 'assistant-directors';

    public const RESOURCE_DESIGNATIONS = 'designations';

    public const RESOURCE_PAY_SCALES = 'pay-scales';

    public const RESOURCE_ORG_DEPARTMENTS = 'org-departments';

    public const RESOURCE_SANCTIONED_STRENGTHS = 'sanctioned-strengths';

    public const RESOURCE_PROJECTS = 'projects';

    public const RESOURCE_QUOTAS = 'quotas';

    public const RESOURCE_EMPLOYEES = 'employee';

    public const RESOURCE_DEPUTATION_EMPLOYEES = 'deputation-employees';

    public const RESOURCE_ATTENDANCES = 'attendances';

    public const RESOURCE_LEAVE_REQUESTS = 'leave-management';

    public const RESOURCE_JOBS = 'jobs';

    public const RESOURCE_KNOWLEDGE_HUB = 'knowledge-hub';

    /** Filament custom page slugs (plural / nested). */
    public const PAGE_REPORTS = 'reports';

    public const PAGE_EMPLOYEE_POOL = 'employee-pool';

    public const PAGE_EMPLOYEE_RECORDS = 'employee-records';

    public const PAGE_EMPLOYEE_RECORDS_MODULE = 'employee-records/{module}';

    public const PAGE_SANCTIONED_STRENGTH = 'sanctioned-strength';

    public const PAGE_DISTRIBUTED_SEATS = 'distributed-seats';

    public const PAGE_BUDGET_SETTINGS = 'budget-settings';

    public const PAGE_BUDGET_SETTINGS_CREATE = 'budget-settings/create';

    public const PAGE_BUDGET_SETTINGS_EDIT = 'budget-settings/{record}/edit';

    public const PAGE_MEDICAL_BUDGET_SETTINGS = 'medical-budget-settings';

    public const PAGE_MEDICAL_BUDGET_SETTINGS_CREATE = 'medical-budget-settings/create';

    public const PAGE_MEDICAL_BUDGET_SETTINGS_EDIT = 'medical-budget-settings/{record}/edit';

    public const PAGE_MEDICAL_BUDGET_SETTINGS_REAPPROPRIATE = 'medical-budget-settings/{record}/reappropriate';

    public const PAGE_MEDICAL_BUDGET_SETTINGS_REAPPROPRIATION_HISTORY = 'medical-budget-settings/{record}/reappropriation-history';

    public const PAGE_HOUSE_BUDGET_SETTINGS = 'house-budget-settings';

    public const PAGE_HOUSE_BUDGET_SETTINGS_CREATE = 'house-budget-settings/create';

    public const PAGE_HOUSE_BUDGET_SETTINGS_EDIT = 'house-budget-settings/{record}/edit';

    public const PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATE = 'house-budget-settings/{record}/reappropriate';

    public const PAGE_HOUSE_BUDGET_SETTINGS_REAPPROPRIATION_HISTORY = 'house-budget-settings/{record}/reappropriation-history';

    public const PAGE_ORGANIZATIONAL_STRUCTURE = 'office-structure';

    public const PAGE_ORGANIZATIONAL_STRUCTURE_REGIONAL_CREATE = 'office-structure/regional/create';

    public const PAGE_ORGANIZATIONAL_STRUCTURE_REGIONAL_EDIT = 'office-structure/regional/{record}/edit';

    public const PAGE_ORGANIZATIONAL_STRUCTURE_SUB_CREATE = 'office-structure/sub/create';

    public const PAGE_ORGANIZATIONAL_STRUCTURE_SUB_EDIT = 'office-structure/sub/{record}/edit';

    /** Settings → Portal Access Manager (OPS portal access allowlist). */
    public const PAGE_PORTAL_ACCESS_MANAGER = 'portal-access-manager';

    public const PAGE_PORTAL_ACCESS_MANAGER_GRANT = 'portal-access-manager/grant';

    /** @deprecated Use PAGE_PORTAL_ACCESS_MANAGER */
    public const PAGE_USER_MANAGER = self::PAGE_PORTAL_ACCESS_MANAGER;

    /** @deprecated Use PAGE_PORTAL_ACCESS_MANAGER_GRANT */
    public const PAGE_USER_MANAGER_GRANT = self::PAGE_PORTAL_ACCESS_MANAGER_GRANT;

    /** ESS (employee self-service) portal pages. */
    public const PAGE_MY_LEAVE_REQUESTS = 'leave-requests';

    public const PAGE_MY_ATTENDANCE = 'attendance';

    public const PAGE_MY_KNOWLEDGE_HUB = 'knowledge';

    public const PAGE_MY_HOUSE_REQUISITION = 'my-house-requisition';

    public const PAGE_MY_MEDICAL_REIMBURSEMENT = 'my-medical-reimbursement';

    public const PAGE_ONBOARDING_CHECKLISTS = 'onboarding-checklists';

    /**
     * @return array<string, string> old admin path (no /admin prefix) => new path (no /admin prefix)
     */
    public static function legacyAdminPathRedirects(): array
    {
        return [
            'hrms/my-leave' => self::PAGE_MY_LEAVE_REQUESTS,
            'hrms/my-attendance' => self::PAGE_MY_ATTENDANCE,
            'hrms/my-leave-requests' => self::PAGE_MY_LEAVE_REQUESTS,
            'hrms/onboarding-checklist' => self::PAGE_ONBOARDING_CHECKLISTS,
            'my-leave' => self::PAGE_MY_LEAVE_REQUESTS,
            'my-leave-requests' => self::PAGE_MY_LEAVE_REQUESTS,
            'my-attendance' => self::PAGE_MY_ATTENDANCE,
            'hrms/knowledge' => self::PAGE_MY_KNOWLEDGE_HUB,
            'onboarding-checklist' => self::PAGE_ONBOARDING_CHECKLISTS,
            // Legacy create shortcut → Medical create (hub list lives at PAGE_BUDGET_SETTINGS).
            'budget-settings/create' => self::PAGE_MEDICAL_BUDGET_SETTINGS_CREATE,
            // Renamed Organizational Structure → Office Structure (nested paths via /{path} catch-all).
            'organizational-structure' => self::PAGE_ORGANIZATIONAL_STRUCTURE,
            'user-manager' => self::PAGE_PORTAL_ACCESS_MANAGER,
            'user-manager/grant' => self::PAGE_PORTAL_ACCESS_MANAGER_GRANT,
            'recruitment/pipeline' => self::RESOURCE_JOBS,
            'recruitment/schedule-interview' => self::RESOURCE_JOBS,
            'recruitment' => self::RESOURCE_JOBS,
            'recruitments/pipelines' => self::RESOURCE_JOBS,
            'recruitments/interview-schedules' => self::RESOURCE_JOBS,
            'hrms/recruitment/pipeline' => self::RESOURCE_JOBS,
            'hrms/recruitment/schedule-interview' => self::RESOURCE_JOBS,
            'hrms/recruitment' => self::RESOURCE_JOBS,
            'hrms/attendance/import-template' => self::RESOURCE_ATTENDANCES.'/import-template',
            'hrms/payroll' => 'payroll',
            'hrms/payroll/run' => 'payroll/run',
            'hrms/reports' => 'reports',
            'reports/sanctioned-strength' => self::PAGE_SANCTIONED_STRENGTH,
            'reports/distributed-seats' => self::PAGE_DISTRIBUTED_SEATS,
            'hrms/ess/payslips' => 'ess/payslips',
        ];
    }

    public static function adminPath(string $segment): string
    {
        return '/'.self::ADMIN_PREFIX.'/'.ltrim($segment, '/');
    }

    /** Canonical sidebar/index URL for a Filament resource slug (e.g. /admin/employees). */
    public static function resourceIndexUrl(string $slug): string
    {
        return url(self::adminPath($slug));
    }

    /** Canonical sidebar URL for a Filament custom page slug (e.g. /admin/reports). */
    public static function pageUrl(string $slug): string
    {
        return url(self::adminPath($slug));
    }

    public static function filamentPageRouteName(string $slug): string
    {
        $normalized = str_replace(['/', '{', '}'], ['.', '', ''], $slug);

        return 'filament.admin.pages.'.$normalized;
    }

    public static function routeIsFilamentPage(string $slug): bool
    {
        $base = self::filamentPageRouteName($slug);

        return request()->routeIs($base) || request()->routeIs($base.'.*');
    }

    public static function routeIsFilamentResource(string $slug): bool
    {
        return request()->routeIs('filament.admin.resources.'.$slug.'.*');
    }

    /**
     * Path segments (admin/{segment}/…) for Filament pages that use the HRMS shell welcome bar.
     *
     * @return list<string>
     */
    public static function filamentShellPathSegments(): array
    {
        return array_values(array_unique(array_merge(
            array_values(HrmsOrganogram::LEVEL_URL_SLUGS),
            [
                self::RESOURCE_EMPLOYEES,
                self::PAGE_EMPLOYEE_POOL,
                self::PAGE_EMPLOYEE_RECORDS,
                self::RESOURCE_DEPUTATION_EMPLOYEES,
                self::RESOURCE_DESIGNATIONS,
                self::RESOURCE_PAY_SCALES,
                self::RESOURCE_ORG_DEPARTMENTS,
                self::RESOURCE_SANCTIONED_STRENGTHS,
                self::RESOURCE_PROJECTS,
                self::RESOURCE_QUOTAS,
                self::PAGE_BUDGET_SETTINGS,
                self::PAGE_MEDICAL_BUDGET_SETTINGS,
                self::PAGE_HOUSE_BUDGET_SETTINGS,
                self::PAGE_ORGANIZATIONAL_STRUCTURE,
                self::PAGE_PORTAL_ACCESS_MANAGER,
                self::PAGE_PORTAL_ACCESS_MANAGER_GRANT,
                self::RESOURCE_ATTENDANCES,
                self::RESOURCE_LEAVE_REQUESTS,
                self::RESOURCE_JOBS,
                self::RESOURCE_KNOWLEDGE_HUB,
                self::PAGE_REPORTS,
                self::PAGE_SANCTIONED_STRENGTH,
                self::PAGE_DISTRIBUTED_SEATS,
                self::PAGE_MY_LEAVE_REQUESTS,
                self::PAGE_MY_ATTENDANCE,
                self::PAGE_MY_KNOWLEDGE_HUB,
                self::PAGE_MY_HOUSE_REQUISITION,
                self::PAGE_MY_MEDICAL_REIMBURSEMENT,
                self::PAGE_ONBOARDING_CHECKLISTS,
                'profile',
            ],
        )));
    }

    /**
     * Whether the current Filament request should show the HRMS welcome bar and shell header chrome.
     * Shown on every authenticated admin HRMS page (not dashboard-only).
     */
    public static function isFilamentHrmsShellRequest(?\App\Models\User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user || ! Hrms::can($user)) {
            return false;
        }

        return request()->routeIs('filament.admin.*');
    }
}
