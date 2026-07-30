<?php

declare(strict_types=1);

/**
 * HRMS employee activity email notifications (registration_sys-style: Mailable + Job + EmailActivityLog).
 */
return [

    'enabled' => (bool) env('HRMS_NOTIFICATIONS_ENABLED', true),

    'mail_queue_name' => env('MAIL_QUEUE_NAME', 'default'),

    'mail_rate_per_second' => max(1, (int) env('MAIL_RATE_PER_SECOND', 1)),

    'mail_sleep_seconds_before_send' => max(0, (int) env('MAIL_SLEEP_BEFORE_SEND', 2)),

    'mail_smtp_rate_limit_release_seconds' => max(60, (int) env('MAIL_SMTP_RATE_LIMIT_RELEASE_SECONDS', 7200)),

    /*
    | Per-activity toggles. Keys match App\Support\HrmsEmailActivityType constants.
    */
    'activities' => [
        'employee_created' => true,
        'transfer' => true,
        'disciplinary' => true,
        'extension' => true,
        'deputation' => true,
        'posting' => true,
        'service_records' => true,
        'house_requisition' => true,
        'medical_reimbursement' => true,
        'status_changed' => true,
        // Off unless product asks later:
        'employment_type_change' => false,
        'documents' => false,
        'education' => false,
        'training' => false,
        'profile_updated' => false,
        'death_case' => false,
    ],
];
