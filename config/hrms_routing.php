<?php

/**
 * HRMS routing conventions (see App\Support\HrmsRouting).
 *
 * - Plural kebab-case URI segments for resource collections
 * - Flat organogram: /head, /wings, /deputy-directors, /assistant-directors
 * - snake_case route parameter names
 * - Legacy URLs: routes/hrms-legacy-url-redirects.php (301)
 */
return [
    'admin_prefix' => 'admin',
    'api_prefix' => 'hrms-api',
];
