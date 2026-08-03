<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | HRMS database table prefix
    |--------------------------------------------------------------------------
    |
    | Sprint guide: all HR tables use hrms_* (shared unified DB).
    |
    */
    'table_prefix' => 'hrms_',

    /*
    |--------------------------------------------------------------------------
    | HRMS system id (sys_systems.systemId) for RBAC permissions & roles
    |--------------------------------------------------------------------------
    */
    'system_id' => (int) env('HRMS_SYSTEM_ID', 8),

    /*
    |--------------------------------------------------------------------------
    | Login table `super` column values that imply full HRMS UI access
    |--------------------------------------------------------------------------
    |
    | Platform admins often do not have sys_roles.roleCode = "admin"; they are
    | identified by legacy login.super (see RoleUsersSeeder). RBAC checks alone
    | would deny HRMS pages with 403 for those users unless listed here.
    |
    */
    'platform_super_levels_full_access' => array_values(array_filter(array_map(
        static fn (string $v): int => (int) trim($v),
        explode(',', (string) env('HRMS_PLATFORM_SUPER_LEVELS', '1,4,6'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Attendance (Sprint 2)
    |--------------------------------------------------------------------------
    |
    | Late if check-in time is strictly after this clock time on the same date.
    | Half-day if total worked hours is below the minimum full-day threshold.
    |
    */
    'attendance_late_after' => (string) env('HRMS_ATTENDANCE_LATE_AFTER', '09:30:00'),

    'attendance_minimum_full_day_hours' => (float) env('HRMS_ATTENDANCE_MIN_FULL_DAY_HOURS', 4),

    /*
    |--------------------------------------------------------------------------
    | Recruitment — interview overlap detection (Module 6)
    |--------------------------------------------------------------------------
    |
    | Each scheduled interview occupies a fixed-length window starting at
    | scheduledAt for conflict checks (same interviewer, overlapping time).
    |
    */
    'recruitment_interview_slot_minutes' => (int) env('HRMS_RECRUITMENT_INTERVIEW_SLOT_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Financial year (Pakistan federal: 1 July – 30 June)
    |--------------------------------------------------------------------------
    */
    'fy' => [
        'start_month' => (int) env('HRMS_FY_START_MONTH', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Medical reimbursement — default FY budget (overridden by hrms_fy_budgets)
    |--------------------------------------------------------------------------
    */
    'medical_budget' => [
        'allocated_for_fy' => (float) env('HRMS_MEDICAL_BUDGET_ALLOCATED', 5_000_000),
        'reappropriation' => (float) env('HRMS_MEDICAL_BUDGET_REAPPROPRIATION', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | House requisition — default FY budget (overridden by hrms_fy_budgets)
    |--------------------------------------------------------------------------
    */
    'house_budget' => [
        'allocated_for_fy' => (float) env('HRMS_HOUSE_BUDGET_ALLOCATED', 5_000_000),
        'reappropriation' => (float) env('HRMS_HOUSE_BUDGET_REAPPROPRIATION', 0),
    ],
];
