<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Incremental window
    |--------------------------------------------------------------------------
    |
    | First sync is always full history (chunked).
    | Overlap days re-read recent days on later syncs so late check-outs update.
    |
    */
    'overlap_days' => (int) env('HRMS_ACCESS_SYNC_OVERLAP_DAYS', 2),

    /*
    |--------------------------------------------------------------------------
    | Chunking (first / full sync)
    |--------------------------------------------------------------------------
    |
    | Full sync splits work into badge batches × exclusive month windows so
    | each queued Job stays bounded. Incremental sync chunks by badge only
    | (single date window from watermark − overlap).
    |
    */
    'badge_chunk_size' => max(1, (int) env('HRMS_ACCESS_SYNC_BADGE_CHUNK_SIZE', 40)),

    // false = one date window for full sync (far fewer Jobs; better for local VPN testing).
    'chunk_by_month' => filter_var(env('HRMS_ACCESS_SYNC_CHUNK_BY_MONTH', false), FILTER_VALIDATE_BOOL),

    /*
    | Fallback / floor for full sync start (also clamps absurd Access MIN dates).
    */
    'full_sync_fallback_start' => env('HRMS_ACCESS_SYNC_FULL_FALLBACK_START', '2024-01-01'),

    /*
    | Hard cap: never plan more than this many month windows on a full sync,
    | even if Access MIN(CHECKTIME) is decades old.
    */
    'max_full_sync_months' => max(1, (int) env('HRMS_ACCESS_SYNC_MAX_FULL_MONTHS', 24)),

    /*
    |--------------------------------------------------------------------------
    | Access LeaveClass name → HRMS hrms_leave_types.code
    |--------------------------------------------------------------------------
    |
    | Names are matched case-insensitively after trim. Unmapped types are skipped.
    |
    */
    'leave_class_map' => [
        'casual' => 'casual',
        'casual leave' => 'casual',
        'sick' => 'sick',
        'sick leave' => 'sick',
        'annual' => 'annual',
        'annual leave' => 'annual',
        'emergency' => 'emergency',
        'emergency leave' => 'emergency',
        'short' => 'casual',
        'short leave' => 'casual',
        'maternity' => 'maternity',
        'maternity leave' => 'maternity',
        'paternity' => 'paternity',
        'paternity leave' => 'paternity',
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    */
    'queue' => env('HRMS_ACCESS_SYNC_QUEUE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Dedicated channel (see config/logging.php → access_sync) writing to
    | storage/logs/access-sync-YYYY-MM-DD.log
    |
    */
    'log_channel' => env('HRMS_ACCESS_SYNC_LOG_CHANNEL', 'access_sync'),

];
