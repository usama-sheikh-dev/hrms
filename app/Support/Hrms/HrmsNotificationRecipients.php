<?php

declare(strict_types=1);

namespace App\Support\Hrms;

use App\Models\HrmsEmployee;
use App\Models\User;

final class HrmsNotificationRecipients
{
    /**
     * Personal email on the employee profile (hrms_employees.email).
     * Used for create/welcome and as the primary inbox for activity emails.
     */
    public static function personalEmail(HrmsEmployee $employee): ?string
    {
        $value = trim((string) ($employee->getAttribute('email') ?? ''));

        return ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL))
            ? $value
            : null;
    }

    /**
     * Resolve employee mailbox: personal email → officialEmail → linked login.
     */
    public static function employeeMailTarget(HrmsEmployee $employee, bool $personalOnly = false): ?string
    {
        $personal = self::personalEmail($employee);
        if ($personal !== null) {
            return $personal;
        }

        if ($personalOnly) {
            return null;
        }

        $official = trim((string) ($employee->getAttribute('officialEmail') ?? ''));
        if ($official !== '' && filter_var($official, FILTER_VALIDATE_EMAIL)) {
            return $official;
        }

        $uid = (int) ($employee->uid ?? 0);
        if ($uid < 1) {
            return null;
        }

        $loginEmail = User::query()
            ->where('loginId', $uid)
            ->value('email');

        $loginEmail = trim((string) $loginEmail);

        return ($loginEmail !== '' && filter_var($loginEmail, FILTER_VALIDATE_EMAIL))
            ? $loginEmail
            : null;
    }
}
