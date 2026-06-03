<?php

/**
 * HRMS routing conventions (see App\Support\HrmsRouting).
 *
 * - Plural kebab-case URI segments for resource collections
 * - Nested parents: /sections/{section}/sub-sections, /recruitments/applications/{application}/employee-conversions
 * - snake_case route parameter names
 * - Legacy URLs: routes/hrms-legacy-url-redirects.php (301)
 */
return [
    'admin_prefix' => 'admin',
    'api_prefix' => 'hrms-api',
];
