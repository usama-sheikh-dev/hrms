<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Jobs\SendHrmsEmployeeActivityEmailJob;
use App\Mail\HrmsEmployeeActivityMail;
use App\Models\HrmsEmployee;
use App\Models\User;
use App\Support\Hrms\HrmsNotificationRecipients;
use App\Support\HrmsEmailActivityType;
use App\Support\HrmsPeriodExpiry;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Dispatches employee-facing activity emails (registration_sys: Service → Job → Mailable → EmailActivityLog).
 */
final class HrmsEmployeeNotificationService
{
    /**
     * Welcome / create — always to the employee's personal email (hrms_employees.email).
     *
     * @param  array{username?: string|null, password?: string|null}|null  $credentials
     */
    public function notifyEmployeeCreated(HrmsEmployee $employee, ?array $credentials = null): void
    {
        $employee->refresh();

        $detailRows = [
            ['label' => 'Employee/File Number', 'value' => filled($employee->empNumber) ? (string) $employee->empNumber : '—'],
            ['label' => 'Registered Email Address', 'value' => filled($employee->email) ? (string) $employee->email : '—'],
        ];

        $username = trim((string) ($credentials['username'] ?? ''));
        $password = (string) ($credentials['password'] ?? '');
        if ($username !== '') {
            $detailRows[] = ['label' => 'Username', 'value' => $username];
        }
        if ($password !== '') {
            $detailRows[] = ['label' => 'Initial password', 'value' => $password];
        }

        $summary = 'Your employee profile has been created in NAVTTC HRMS. Please keep this email for your records.';

        $this->notifyActivity(
            $employee,
            HrmsEmailActivityType::EMPLOYEE_CREATED,
            $detailRows,
            $summary,
            null,
            personalEmailOnly: true,
        );
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $detailRows
     */
    public function notifyActivity(
        HrmsEmployee $employee,
        string $activityKey,
        array $detailRows = [],
        ?string $customSummary = null,
        ?string $actorLabel = null,
        bool $personalEmailOnly = false,
    ): void {
        if (! HrmsEmailActivityType::isEnabled($activityKey)) {
            return;
        }

        $to = HrmsNotificationRecipients::employeeMailTarget($employee, $personalEmailOnly);
        if ($to === null) {
            Log::info('hrms.notification.skipped_no_email', [
                'employeeId' => $employee->getKey(),
                'activity' => $activityKey,
                'personalOnly' => $personalEmailOnly,
            ]);

            return;
        }

        $name = $employee->full_name !== '' ? $employee->full_name : 'Employee';
        $label = HrmsEmailActivityType::label($activityKey);
        $actor = $actorLabel ?? $this->resolveActorLabel();
        $summary = $customSummary ?? (e($label).' was recorded on your HRMS profile'
            .($actor !== null ? ' by <strong>'.e($actor).'</strong>' : '')
            .'.');

        // File number / registered email / login credentials only on create (caller-provided rows).
        // Other activities send only their own detail rows.
        $rows = $detailRows;

        $mail = new HrmsEmployeeActivityMail(
            subjectLine: HrmsEmailActivityType::subject($activityKey, $name),
            activityKey: $activityKey,
            emailTitle: $label,
            preheaderText: strip_tags($summary),
            greetingName: $name,
            mainHtml: '<p style="margin:0 0 16px;font-size:16px;line-height:1.55;color:#334155;">'.$summary.'</p>',
            detailRows: $rows,
            actorLabel: $actor,
        );

        $dispatch = function () use ($to, $mail, $activityKey, $employee): void {
            SendHrmsEmployeeActivityEmailJob::dispatch(
                $to,
                $mail,
                $activityKey,
                (int) $employee->getKey(),
            );
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($dispatch);
        } else {
            $dispatch();
        }
    }

    /**
     * Period expiry reminder to the employee and HR admins (separate messages).
     *
     * @param  array<int, array{label: string, value: string}>  $detailRows
     * @return array{employee: bool, admins: int}
     */
    public function notifyPeriodExpiry(
        HrmsEmployee $employee,
        string $periodKind,
        CarbonInterface $endDate,
        int $daysRemaining,
        int $milestoneDays,
        array $detailRows = [],
    ): array {
        $activityKey = HrmsEmailActivityType::PERIOD_EXPIRY;
        if (! HrmsEmailActivityType::isEnabled($activityKey)) {
            return ['employee' => false, 'admins' => 0];
        }

        $kindLabel = HrmsPeriodExpiry::kindLabel($periodKind);
        $endFormatted = $endDate->format('d-m-Y');
        $daysLabel = $daysRemaining === 1 ? '1 day' : $daysRemaining.' days';
        $employeeName = $employee->full_name !== '' ? $employee->full_name : 'Employee';

        $result = ['employee' => false, 'admins' => 0];

        $employeeTo = HrmsNotificationRecipients::employeeMailTarget($employee);
        if ($employeeTo !== null) {
            $summary = 'Your <strong>'.e($kindLabel).'</strong> period ends in <strong>'.e($daysLabel)
                .'</strong> (on <strong>'.e($endFormatted).'</strong>). Please contact HR if an extension or further action is required.';

            $this->dispatchActivityMail(
                $employeeTo,
                $activityKey,
                $employee,
                HrmsEmailActivityType::subject($activityKey, $employeeName),
                HrmsEmailActivityType::label($activityKey),
                $summary,
                $employeeName,
                $detailRows,
            );
            $result['employee'] = true;
        } else {
            Log::info('hrms.period_expiry.skipped_no_employee_email', [
                'employeeId' => $employee->getKey(),
            ]);
        }

        $adminEmails = HrmsNotificationRecipients::hrAdminEmailsForEmployee($employee);
        $employeeEmailNorm = $employeeTo !== null ? strtolower($employeeTo) : null;

        $adminSummary = '<strong>'.e($employeeName).'</strong>'
            .(filled($employee->empNumber) ? ' ('.e((string) $employee->empNumber).')' : '')
            .' — <strong>'.e($kindLabel).'</strong> ends in <strong>'.e($daysLabel)
            .'</strong> (on <strong>'.e($endFormatted).'</strong>).';

        foreach ($adminEmails as $adminEmail) {
            if ($employeeEmailNorm !== null && strtolower($adminEmail) === $employeeEmailNorm) {
                continue;
            }

            $this->dispatchActivityMail(
                $adminEmail,
                $activityKey,
                $employee,
                '[HRMS] '.$kindLabel.' ending soon — '.$employeeName,
                HrmsEmailActivityType::label($activityKey),
                $adminSummary,
                'HR Admin',
                $detailRows,
            );
            $result['admins']++;
        }

        return $result;
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $detailRows
     */
    private function dispatchActivityMail(
        string $to,
        string $activityKey,
        HrmsEmployee $employee,
        string $subjectLine,
        string $emailTitle,
        string $summaryHtml,
        string $greetingName,
        array $detailRows,
    ): void {
        $mail = new HrmsEmployeeActivityMail(
            subjectLine: $subjectLine,
            activityKey: $activityKey,
            emailTitle: $emailTitle,
            preheaderText: strip_tags($summaryHtml),
            greetingName: $greetingName,
            mainHtml: '<p style="margin:0 0 16px;font-size:16px;line-height:1.55;color:#334155;">'.$summaryHtml.'</p>',
            detailRows: $detailRows,
            actorLabel: null,
        );

        $dispatch = function () use ($to, $mail, $activityKey, $employee): void {
            SendHrmsEmployeeActivityEmailJob::dispatch(
                $to,
                $mail,
                $activityKey,
                (int) $employee->getKey(),
            );
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($dispatch);
        } else {
            $dispatch();
        }
    }

    private function resolveActorLabel(): ?string
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return null;
        }

        $name = trim((string) ($user->getAttribute('Name') ?? $user->getAttribute('name') ?? $user->username ?? ''));

        return $name !== '' ? $name : null;
    }

    /**
     * Queue demo emails to a test inbox (Mailtrap) and optionally write HTML previews.
     *
     * @return list<array{type: string, status: string, subject?: string, preview?: string, error?: string, note?: string}>
     */
    public function sendDemoNotifications(
        string $toEmail,
        string $type = 'all',
        ?int $employeeId = null,
        bool $writePreviews = true,
        bool $sync = false,
        bool $previewOnly = false,
    ): array {
        $toEmail = trim($toEmail);
        if (! $previewOnly && ($toEmail === '' || ! filter_var($toEmail, FILTER_VALIDATE_EMAIL))) {
            throw new \InvalidArgumentException('A valid --to recipient email is required (unless using --preview-only).');
        }

        $employee = $this->resolveDemoEmployee($employeeId);
        $types = $this->demoTypeList($type);
        $results = [];
        $previewDir = storage_path('app/hrms-mail-previews');

        if ($writePreviews && ! is_dir($previewDir)) {
            mkdir($previewDir, 0755, true);
        }

        foreach ($types as $activityKey) {
            $previewPath = null;

            try {
                [$mail, $detailNote] = $this->buildDemoMail($employee, $activityKey);
                $subject = $mail->envelope()->subject ?? HrmsEmailActivityType::subject($activityKey, $employee->full_name);

                if ($writePreviews) {
                    $html = $mail->render();
                    $previewPath = $previewDir.DIRECTORY_SEPARATOR.$activityKey.'.html';
                    file_put_contents($previewPath, $html);
                }

                if ($previewOnly) {
                    $results[] = [
                        'type' => $activityKey,
                        'status' => 'preview',
                        'subject' => $subject,
                        'preview' => $previewPath,
                        'note' => $detailNote,
                    ];

                    continue;
                }

                if ($sync) {
                    \Illuminate\Support\Facades\Mail::to($toEmail)->send($mail);
                } else {
                    SendHrmsEmployeeActivityEmailJob::dispatch(
                        $toEmail,
                        $mail,
                        $activityKey,
                        (int) $employee->getKey(),
                    );
                }

                $results[] = [
                    'type' => $activityKey,
                    'status' => $sync ? 'sent' : 'queued',
                    'subject' => $subject,
                    'preview' => $previewPath,
                    'note' => $detailNote,
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'type' => $activityKey,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                    'preview' => $previewPath,
                ];
            }
        }

        return $results;
    }

    /**
     * @return list<string>
     */
    private function demoTypeList(string $type): array
    {
        $all = [
            HrmsEmailActivityType::EMPLOYEE_CREATED,
            HrmsEmailActivityType::TRANSFER,
            HrmsEmailActivityType::DISCIPLINARY,
            HrmsEmailActivityType::EXTENSION,
            HrmsEmailActivityType::DEPUTATION,
            HrmsEmailActivityType::POSTING,
            HrmsEmailActivityType::SERVICE_RECORDS,
            HrmsEmailActivityType::HOUSE_REQUISITION,
            HrmsEmailActivityType::MEDICAL_REIMBURSEMENT,
            HrmsEmailActivityType::STATUS_CHANGED,
            HrmsEmailActivityType::PERIOD_EXPIRY,
        ];

        $type = strtolower(trim($type));
        if ($type === '' || $type === 'all') {
            return $all;
        }

        if (! in_array($type, $all, true)) {
            throw new \InvalidArgumentException('Unknown type "'.$type.'". Use: all | '.implode(' | ', $all));
        }

        return [$type];
    }

    private function resolveDemoEmployee(?int $employeeId): HrmsEmployee
    {
        if ($employeeId !== null && $employeeId > 0) {
            $employee = HrmsEmployee::query()->find($employeeId);
            if (! $employee) {
                throw new \InvalidArgumentException('Employee id '.$employeeId.' not found.');
            }

            return $employee;
        }

        $employee = HrmsEmployee::query()->orderByDesc('id')->first();
        if ($employee) {
            return $employee;
        }

        throw new \InvalidArgumentException('No employees found. Create an employee first or pass --employee=ID.');
    }

    /**
     * @return array{0: HrmsEmployeeActivityMail, 1: string}
     */
    private function buildDemoMail(HrmsEmployee $employee, string $activityKey): array
    {
        $name = $employee->full_name !== '' ? $employee->full_name : 'Demo Employee';
        $label = HrmsEmailActivityType::label($activityKey);
        $actor = 'HRMS Admin (demo)';

        $samples = match ($activityKey) {
            HrmsEmailActivityType::EMPLOYEE_CREATED => [
                'summary' => 'Your employee profile has been created in NAVTTC HRMS. Please keep this email for your records.',
                'rows' => [
                    ['label' => 'Employee/File Number', 'value' => filled($employee->empNumber) ? (string) $employee->empNumber : 'F.NO 1-001/2026-Admin'],
                    ['label' => 'Registered Email Address', 'value' => filled($employee->email) ? (string) $employee->email : 'employee.demo@example.com'],
                    ['label' => 'Username', 'value' => 'demo.employee'],
                    ['label' => 'Initial password', 'value' => 'ChangeMe@123'],
                ],
                'note' => 'welcome sample (includes demo credentials)',
            ],
            HrmsEmailActivityType::TRANSFER => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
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
                'note' => 'transfer sample',
            ],
            HrmsEmailActivityType::DISCIPLINARY => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
                'rows' => [
                    ['label' => 'Penalty type', 'value' => 'minor'],
                    ['label' => 'Penalty', 'value' => 'Warning'],
                    ['label' => 'Date of penalty', 'value' => now()->format('d-m-Y')],
                ],
                'note' => 'disciplinary sample',
            ],
            HrmsEmailActivityType::EXTENSION => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
                'rows' => [
                    ['label' => 'Extension', 'value' => 'Further period recorded (demo)'],
                ],
                'note' => 'extension sample',
            ],
            HrmsEmailActivityType::DEPUTATION => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
                'rows' => [
                    ['label' => 'Parent office', 'value' => 'Parent Department (demo)'],
                    ['label' => 'Date of joining in NAVTTC', 'value' => now()->subYear()->format('d-m-Y')],
                    ['label' => 'Completion date', 'value' => now()->addYears(2)->format('d-m-Y')],
                ],
                'note' => 'deputation sample',
            ],
            HrmsEmailActivityType::POSTING => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
                'rows' => [
                    ['label' => 'Date from', 'value' => now()->format('d-m-Y')],
                    ['label' => 'Date to', 'value' => '—'],
                    ['label' => 'Designation', 'value' => 'Demo Designation'],
                ],
                'note' => 'posting sample',
            ],
            HrmsEmailActivityType::SERVICE_RECORDS => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
                'rows' => [
                    ['label' => 'Update', 'value' => 'Service history refreshed (demo)'],
                ],
                'note' => 'service records sample',
            ],
            HrmsEmailActivityType::HOUSE_REQUISITION => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
                'rows' => [
                    ['label' => 'Type of accommodation', 'value' => 'Government accommodation'],
                ],
                'note' => 'house requisition sample',
            ],
            HrmsEmailActivityType::MEDICAL_REIMBURSEMENT => [
                'summary' => e($label).' was recorded on your HRMS profile by <strong>'.e($actor).'</strong>.',
                'rows' => [
                    ['label' => 'Amount', 'value' => '15000'],
                    ['label' => 'Nature of treatment', 'value' => 'Normal'],
                    ['label' => 'Date of sanction', 'value' => now()->format('d-m-Y')],
                ],
                'note' => 'medical reimbursement sample',
            ],
            HrmsEmailActivityType::STATUS_CHANGED => [
                'summary' => 'Your HRMS employee profile has been marked as <strong>inactive</strong> (demo).',
                'rows' => [
                    ['label' => 'Status', 'value' => 'Inactive'],
                ],
                'note' => 'status change sample',
            ],
            HrmsEmailActivityType::PERIOD_EXPIRY => [
                'summary' => 'Your <strong>Contract</strong> period ends in <strong>15 days</strong> (on <strong>'
                    .now()->addDays(15)->format('d-m-Y').'</strong>). Please contact HR if an extension or further action is required.',
                'rows' => [
                    ['label' => 'Employee', 'value' => $name],
                    ['label' => 'File number', 'value' => filled($employee->empNumber) ? (string) $employee->empNumber : 'F.NO 1-001/2026-Admin'],
                    ['label' => 'Employment type', 'value' => 'Contract (SPPS)'],
                    ['label' => 'Period type', 'value' => 'Contract'],
                    ['label' => 'End date', 'value' => now()->addDays(15)->format('d-m-Y')],
                    ['label' => 'Days remaining', 'value' => '15'],
                    ['label' => 'Reminder', 'value' => '15-day notice'],
                ],
                'note' => 'period expiry sample',
            ],
            default => [
                'summary' => e($label).' demo notification.',
                'rows' => [],
                'note' => 'generic',
            ],
        };

        $rows = $samples['rows'];

        $loginUrl = rtrim((string) config('app.url'), '/').'/login';
        $mail = new HrmsEmployeeActivityMail(
            subjectLine: HrmsEmailActivityType::subject($activityKey, $name),
            activityKey: $activityKey,
            emailTitle: $label,
            preheaderText: strip_tags($samples['summary']),
            greetingName: $name,
            mainHtml: '<p style="margin:0 0 16px;font-size:16px;line-height:1.55;color:#334155;">'.$samples['summary'].'</p>',
            detailRows: $rows,
            actorLabel: $actor,
            ctaUrl: $loginUrl,
            ctaLabel: 'Open HRMS',
        );

        return [$mail, $samples['note']];
    }
}
