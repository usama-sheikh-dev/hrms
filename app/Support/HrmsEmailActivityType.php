<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsEmailActivityType
{
    public const EMPLOYEE_CREATED = 'employee_created';

    public const TRANSFER = 'transfer';

    public const DISCIPLINARY = 'disciplinary';

    public const EXTENSION = 'extension';

    public const DEPUTATION = 'deputation';

    public const POSTING = 'posting';

    public const EMPLOYMENT_TYPE_CHANGE = 'employment_type_change';

    public const DOCUMENTS = 'documents';

    public const EDUCATION = 'education';

    public const TRAINING = 'training';

    public const SERVICE_RECORDS = 'service_records';

    public const HOUSE_REQUISITION = 'house_requisition';

    public const MEDICAL_REIMBURSEMENT = 'medical_reimbursement';

    public const PROFILE_UPDATED = 'profile_updated';

    public const STATUS_CHANGED = 'status_changed';

    public const DEATH_CASE = 'death_case';

    public const PASSWORD_RESET = 'password_reset';

    public const PERIOD_EXPIRY = 'period_expiry';

    /**
     * @return array<string, string> activity key => human label
     */
    public static function labels(): array
    {
        return [
            self::EMPLOYEE_CREATED => 'Employee created',
            self::TRANSFER => 'Transfer',
            self::DISCIPLINARY => 'Disciplinary action',
            self::EXTENSION => 'Extension',
            self::DEPUTATION => 'Deputation',
            self::POSTING => 'Posting',
            self::EMPLOYMENT_TYPE_CHANGE => 'Employment type change',
            self::DOCUMENTS => 'Documents updated',
            self::EDUCATION => 'Education updated',
            self::TRAINING => 'Training recorded',
            self::SERVICE_RECORDS => 'Service records',
            self::HOUSE_REQUISITION => 'House requisition',
            self::MEDICAL_REIMBURSEMENT => 'Medical reimbursement',
            self::PROFILE_UPDATED => 'Profile details updated',
            self::STATUS_CHANGED => 'Employee disabled / reactivated',
            self::DEATH_CASE => 'Death case',
            self::PASSWORD_RESET => 'Password reset',
            self::PERIOD_EXPIRY => 'Period expiry reminder',
        ];
    }

    public static function label(string $key): string
    {
        return self::labels()[$key] ?? $key;
    }

    public static function subject(string $key, string $employeeName = ''): string
    {
        return match ($key) {
            self::EMPLOYEE_CREATED => '[HRMS] Welcome — your employee profile has been created',
            self::TRANSFER => '[HRMS] Transfer recorded',
            self::DISCIPLINARY => '[HRMS] Disciplinary action recorded',
            self::EXTENSION => '[HRMS] Extension recorded',
            self::DEPUTATION => '[HRMS] Deputation update',
            self::POSTING => '[HRMS] Posting update',
            self::EMPLOYMENT_TYPE_CHANGE => '[HRMS] Employment type changed',
            self::DOCUMENTS => '[HRMS] Documents updated',
            self::EDUCATION => '[HRMS] Education records updated',
            self::TRAINING => '[HRMS] Training recorded',
            self::SERVICE_RECORDS => '[HRMS] Service records updated',
            self::HOUSE_REQUISITION => '[HRMS] House requisition recorded',
            self::MEDICAL_REIMBURSEMENT => '[HRMS] Medical reimbursement recorded',
            self::PROFILE_UPDATED => '[HRMS] Your profile details were updated',
            self::STATUS_CHANGED => '[HRMS] Your HRMS access status was updated',
            self::DEATH_CASE => '[HRMS] Death case recorded',
            self::PASSWORD_RESET => 'Reset Your Password — NAVTTC HRMS',
            self::PERIOD_EXPIRY => '[HRMS] Employment period ending soon',
            default => '[HRMS] Notification',
        };
    }

    public static function isEnabled(string $key): bool
    {
        // Security emails always send when the mail pipeline is used.
        if ($key === self::PASSWORD_RESET) {
            return true;
        }

        if (! config('hrms_notifications.enabled', true)) {
            return false;
        }

        return (bool) config('hrms_notifications.activities.'.$key, false);
    }
}
