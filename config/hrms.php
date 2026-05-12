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
];
