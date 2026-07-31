<?php

return [

    /**
     * Accept one-time SSO tokens from registry_sys (/sso/consume?token=...).
     */
    'enabled' => env('NVQF_SSO_ENABLED') !== null
        ? filter_var(env('NVQF_SSO_ENABLED'), FILTER_VALIDATE_BOOLEAN)
        : (bool) (env('APP_ENV') === 'local'),

    /*
    | Inbound /sso/consume: consumer slug + systemId resolved at runtime from
    | tbl_nvqf_systems (by local app systemId) — see NvqfSsoAuthorizationService.
    | admin_portal roles: tbl_nvqf_systems.target_admin_roles (comma-separated), then
    | *_ADMIN / *SUPER_ADMIN* from sys_roles when the column is empty.
    | role_based: any active role on HRMS (systemId 8).
    | Post-login redirect uses Filament admin panel homeUrl (no .env).
    */

    'token_ttl_seconds' => (int) env('NVQF_SSO_TOKEN_TTL', 120),

    'role_based_launch_enabled' => filter_var(env('NVQF_SSO_ROLE_BASED_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

];
