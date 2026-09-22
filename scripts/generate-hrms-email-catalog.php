<?php

declare(strict_types=1);

/**
 * Offline email catalog: HTML previews + PDF (no DB required).
 *
 * Usage: php scripts/generate-hrms-email-catalog.php
 */

use App\Mail\HrmsEmployeeActivityMail;
use App\Mail\PasswordResetMail;
use App\Models\HrmsEmployee;
use App\Support\HrmsEmailActivityType;
use Barryvdh\DomPDF\Facade\Pdf;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$previewDir = storage_path('app/hrms-mail-previews');
if (! is_dir($previewDir)) {
    mkdir($previewDir, 0755, true);
}

$employee = new HrmsEmployee([
    'fullName' => 'Ahmad Khan',
    'empNumber' => 'F.NO 1-001/2026-Admin',
    'email' => 'ahmad.khan@example.com',
]);
$employee->id = 1;

$name = 'Ahmad Khan';
$actor = 'HRMS Admin';
$loginUrl = rtrim((string) config('app.url'), '/').'/login';

$catalog = [
    [
        'key' => HrmsEmailActivityType::EMPLOYEE_CREATED,
        'scenario' => 'Triggered when a new employee profile is created and saved. Sent to the employee’s personal email. May include file number, registered email, username, and initial password if a login was provisioned.',
        'summary' => 'Your employee profile has been created in NAVTTC HRMS. Please keep this email for your records.',
        'rows' => [
            ['label' => 'Employee/File Number', 'value' => 'F.NO 1-001/2026-Admin'],
            ['label' => 'Registered Email Address', 'value' => 'ahmad.khan@example.com'],
            ['label' => 'Username', 'value' => 'ahmad.khan'],
            ['label' => 'Initial password', 'value' => 'ChangeMe@123'],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::POSTING,
        'scenario' => 'Triggered when an employee Posting action is saved (office type, designation, hierarchy, period). Notifies the employee that posting details were updated on their profile.',
        'summary' => 'Posting was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'Date from', 'value' => now()->format('d-m-Y')],
            ['label' => 'Date to', 'value' => '—'],
            ['label' => 'Designation', 'value' => 'Assistant Director'],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::DEPUTATION,
        'scenario' => 'Triggered when a Deputation record is saved on the employee (parent office, joining / completion dates, and related deputation fields).',
        'summary' => 'Deputation was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'Parent office', 'value' => 'Parent Department (demo)'],
            ['label' => 'Date of joining in NAVTTC', 'value' => now()->subYear()->format('d-m-Y')],
            ['label' => 'Completion date', 'value' => now()->addYears(2)->format('d-m-Y')],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::TRANSFER,
        'scenario' => 'Triggered when a Transfer is recorded from Employee → More → Transfer (from / to placement, designations, order details, reason, remarks, effective date, status).',
        'summary' => 'Transfer was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'From office type', 'value' => 'Head Office'],
            ['label' => 'From Head', 'value' => 'Executive Director · HEAD-ED'],
            ['label' => 'From Wing', 'value' => 'Admin & Finance · WING-0001'],
            ['label' => 'From Director', 'value' => 'Director (Admn) · DIR-0001'],
            ['label' => 'From Deputy Director', 'value' => 'DD (Admn) · DD-0001'],
            ['label' => 'From Assistant Director', 'value' => 'AD (Admn-I) · AD-0001'],
            ['label' => 'From Designation', 'value' => 'Assistant'],
            ['label' => 'To office type', 'value' => 'Head Office'],
            ['label' => 'To Wing', 'value' => 'Director General (P&D) · WING-0002'],
            ['label' => 'To Director', 'value' => 'Director (NSIS) · DIR-0006'],
            ['label' => 'To Deputy Director', 'value' => 'DD (NSIS) · DD-0014'],
            ['label' => 'To Assistant Director', 'value' => 'AD (Database) · AD-0009'],
            ['label' => 'To Designation', 'value' => 'Assistant Accounts Officer (Accounts)'],
            ['label' => 'Order number', 'value' => 'TR-2026-014'],
            ['label' => 'Order date', 'value' => now()->format('d-m-Y')],
            ['label' => 'Effective date', 'value' => now()->format('d-m-Y')],
            ['label' => 'Status', 'value' => 'Pending'],
            ['label' => 'Reason', 'value' => 'Operational requirement'],
            ['label' => 'Remarks', 'value' => 'Report on joining date.'],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::EXTENSION,
        'scenario' => 'Triggered when an Extension is saved (contract, deputation, resource person, or additional charge extension).',
        'summary' => 'Extension was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'Extension', 'value' => 'Further period recorded'],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::DISCIPLINARY,
        'scenario' => 'Triggered when a Disciplinary action is recorded (penalty type, penalty, date). Sent so the employee has a record of the action.',
        'summary' => 'Disciplinary action was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'Penalty type', 'value' => 'minor'],
            ['label' => 'Penalty', 'value' => 'Warning'],
            ['label' => 'Date of penalty', 'value' => now()->format('d-m-Y')],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::SERVICE_RECORDS,
        'scenario' => 'Triggered when Service Records are updated on the employee profile.',
        'summary' => 'Service records was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'Update', 'value' => 'Service history refreshed'],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::HOUSE_REQUISITION,
        'scenario' => 'Triggered when a House Requisition is recorded (accommodation type and related allotment details).',
        'summary' => 'House requisition was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'Type of accommodation', 'value' => 'Government accommodation'],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::MEDICAL_REIMBURSEMENT,
        'scenario' => 'Triggered when a Medical Reimbursement claim is recorded (amount, nature of treatment, sanction date).',
        'summary' => 'Medical reimbursement was recorded on your HRMS profile by <strong>'.$actor.'</strong>.',
        'rows' => [
            ['label' => 'Amount', 'value' => '15000'],
            ['label' => 'Nature of treatment', 'value' => 'Normal'],
            ['label' => 'Date of sanction', 'value' => now()->format('d-m-Y')],
        ],
    ],
    [
        'key' => HrmsEmailActivityType::STATUS_CHANGED,
        'scenario' => 'Triggered when an employee is disabled (inactive) or reactivated from the employee list or edit screen.',
        'summary' => 'Your HRMS employee profile has been marked as <strong>inactive</strong>.',
        'rows' => [
            ['label' => 'Status', 'value' => 'Inactive'],
        ],
    ],
];

$sections = [];

foreach ($catalog as $item) {
    $key = $item['key'];
    $label = HrmsEmailActivityType::label($key);
    $subject = HrmsEmailActivityType::subject($key, $name);

    $mail = new HrmsEmployeeActivityMail(
        subjectLine: $subject,
        activityKey: $key,
        emailTitle: $label,
        preheaderText: strip_tags($item['summary']),
        greetingName: $name,
        mainHtml: '<p style="margin:0 0 16px;font-size:16px;line-height:1.55;color:#334155;">'.$item['summary'].'</p>',
        detailRows: $item['rows'],
        actorLabel: $actor,
        ctaUrl: $loginUrl,
        ctaLabel: 'Open HRMS',
    );

    $html = $mail->render();
    $previewPath = $previewDir.DIRECTORY_SEPARATOR.$key.'.html';
    file_put_contents($previewPath, $html);

    $sections[] = [
        'key' => $key,
        'label' => $label,
        'subject' => $subject,
        'scenario' => $item['scenario'],
        'email_html' => $html,
    ];

    echo "Wrote {$previewPath}\n";
}

// Password reset (separate mailable)
$resetMail = new PasswordResetMail(
    'Ahmad Khan',
    rtrim((string) config('app.url'), '/').'/admin/password-reset/demo-token',
    60,
);
$resetHtml = $resetMail->render();
file_put_contents($previewDir.DIRECTORY_SEPARATOR.'password_reset.html', $resetHtml);
echo "Wrote {$previewDir}/password_reset.html\n";

$sections[] = [
    'key' => HrmsEmailActivityType::PASSWORD_RESET,
    'label' => HrmsEmailActivityType::label(HrmsEmailActivityType::PASSWORD_RESET),
    'subject' => HrmsEmailActivityType::subject(HrmsEmailActivityType::PASSWORD_RESET),
    'scenario' => 'Triggered when a user requests a password reset from the Forgot Password / login flow. Always enabled for security. Contains a time-limited reset link.',
    'email_html' => $resetHtml,
];

$pdfHtml = view('emails.hrms.email-catalog-pdf', [
    'generatedAt' => now()->format('d-m-Y H:i'),
    'sections' => $sections,
])->render();

$outDir = storage_path('app/hrms-docs');
if (! is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$pdfPath = $outDir.DIRECTORY_SEPARATOR.'HRMS-Email-Notifications-Catalog.pdf';

Pdf::loadHTML($pdfHtml)
    ->setPaper('a4', 'portrait')
    ->save($pdfPath);

echo "PDF: {$pdfPath}\n";
