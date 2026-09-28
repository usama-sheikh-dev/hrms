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
        'period_expiry' => true,
        // Off unless product asks later:
        'employment_type_change' => false,
        'documents' => false,
        'education' => false,
        'training' => false,
        'profile_updated' => false,
        'death_case' => false,
    ],

    /*
    | Daily schedule: hrms:notify-period-expiry (routes/console.php)
    | Ops (registration_sys pattern): laravel-scheduler.bat every minute + email-queue-worker.bat.
    | Contract / short-term / resource person → 30, 15, 7 days before end.
    | Deputation → 90, 30, 15 days before end.
    | Sent to the employee and HR admins (HRMS_ADMIN + owning AD) via SendHrmsEmployeeActivityEmailJob.
    */
    'period_expiry' => [
        'milestones' => [
            'contract' => array_values(array_filter(array_map(
                'intval',
                explode(',', (string) env('HRMS_PERIOD_EXPIRY_CONTRACT_DAYS', '30,15,7'))
            ))),
            'deputation' => array_values(array_filter(array_map(
                'intval',
                explode(',', (string) env('HRMS_PERIOD_EXPIRY_DEPUTATION_DAYS', '90,30,15'))
            ))),
        ],
        // Extra admin inboxes (comma-separated), always included when valid.
        'admin_emails' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('HRMS_PERIOD_EXPIRY_ADMIN_EMAILS', ''))
        ))),
        'schedule_time' => env('HRMS_PERIOD_EXPIRY_SCHEDULE_TIME', '08:00'),
    ],
];
