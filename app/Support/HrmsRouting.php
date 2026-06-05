<?php

declare(strict_types=1);

namespace App\Support;

/**
 * HRMS URI conventions (aligned with Laravel Route::resource style):
 * - Plural, kebab-case path segments (/admin/employees, /admin/wings)
 * - Nested organogram tiers: /admin/sections/section-1, /admin/sections/section-2
 * - snake_case route parameter names ({section}, {sub_section}, {application})
 * - Filament named routes: filament.admin.resources.{slug}.* / filament.admin.pages.{slug-with-dots}.*
 */
final class HrmsRouting
{
    public const ADMIN_PREFIX = 'admin';

    public const API_PREFIX = 'hrms-api';

    /** Filament resource slugs (plural). */
    public const RESOURCE_WINGS = 'wings';

    public const RESOURCE_DESIGNATIONS = 'designations';

    public const RESOURCE_EMPLOYEES = 'employees';

    public const RESOURCE_ATTENDANCES = 'attendances';

    public const RESOURCE_LEAVE_REQUESTS = 'leave-requests';

    public const RESOURCE_JOBS = 'jobs';

    /** Filament custom page slugs (plural / nested). */
    public const PAGE_TRAININGS = 'trainings';

    public const PAGE_REPORTS = 'reports';

    public const PAGE_MY_LEAVE_REQUESTS = 'my-leave-requests';

    public const PAGE_MY_ATTENDANCE = 'my-attendance';

    public const PAGE_MY_TRAININGS = 'my-trainings';

    public const PAGE_ONBOARDING_CHECKLISTS = 'onboarding-checklists';

    /**
     * @return array<string, string> old admin path (no /admin prefix) => new path (no /admin prefix)
     */
    public static function legacyAdminPathRedirects(): array
    {
        return [
            'hrms/training' => self::PAGE_TRAININGS,
            'hrms/my-training' => self::PAGE_MY_TRAININGS,
            'hrms/my-leave' => self::PAGE_MY_LEAVE_REQUESTS,
            'hrms/my-attendance' => self::PAGE_MY_ATTENDANCE,
            'hrms/onboarding-checklist' => self::PAGE_ONBOARDING_CHECKLISTS,
            'training' => self::PAGE_TRAININGS,
            'my-training' => self::PAGE_MY_TRAININGS,
            'my-leave' => self::PAGE_MY_LEAVE_REQUESTS,
            'onboarding-checklist' => self::PAGE_ONBOARDING_CHECKLISTS,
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
            'hrms/ess/payslips' => 'ess/payslips',
        ];
    }

    public static function adminPath(string $segment): string
    {
        return '/'.self::ADMIN_PREFIX.'/'.ltrim($segment, '/');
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
}
