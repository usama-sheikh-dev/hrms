<?php

/**
 * HRMS routing conventions (see App\Support\HrmsRouting).
 *
 * - Plural kebab-case URI segments for resource collections
 * - Nested organogram: /sections/section-1, /sections/section-2
 * - snake_case route parameter names
 * - Legacy URLs: routes/hrms-legacy-url-redirects.php (301)
 */
return [
    'admin_prefix' => 'admin',
    'api_prefix' => 'hrms-api',
];
