<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Filament registration dashboard: use static demo JSON
    |--------------------------------------------------------------------------
    |
    | When true, /admin/dashboard loads KPIs, charts, and tables from
    | public/data/filament-registration-dashboard-demo.json (merged into
    | Livewire $dashboardData as filamentRegistrationDemo) instead of the DB.
    | NVQF front-end charts still use nvqf-dashboard-data.json as before.
    |
    */
    'use_demo_json' => env('NVQF_DASHBOARD_USE_DEMO_JSON', true),

    'nvqf_data_path' => env('NVQF_DASHBOARD_DATA_PATH', 'data/nvqf-dashboard-data.json'),

    'filament_demo_path' => env('NVQF_DASHBOARD_FILAMENT_DEMO_PATH', 'data/filament-registration-dashboard-demo.json'),

];
