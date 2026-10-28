<?php

declare(strict_types=1);

namespace App\Support\Hrms;

use App\Models\HrmsEmployee;
use App\Models\SysRole;
use App\Models\SysUserRole;
use App\Models\User;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Support\Facades\Schema;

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

    /**
     * HRMS_ADMIN (+ platform admin) and the AD portal that owns the employment type,
     * plus optional config emails. Deduped, lowercased for comparison.
     *
     * @return list<string>
     */
    public static function hrAdminEmailsForEmployee(HrmsEmployee $employee): array
    {
        $emails = [];

        foreach ((array) config('hrms_notifications.period_expiry.admin_emails', []) as $raw) {
            $normalized = self::normalizeEmail((string) $raw);
            if ($normalized !== null) {
                $emails[$normalized] = $normalized;
            }
        }

        foreach (self::roleUserEmails(self::adminRoleCodesForEmployee($employee)) as $email) {
            $emails[$email] = $email;
        }

        return array_values($emails);
    }

    /**
     * @return list<string>
     */
    private static function adminRoleCodesForEmployee(HrmsEmployee $employee): array
    {
        $roles = ['HRMS_ADMIN', 'admin'];

        $code = (string) ($employee->employeeType?->code ?? '');
        if ($code === '') {
            return $roles;
        }

        $canonical = HrmsEmployeeTypeCatalog::canonicalizeCode($code) ?? $code;

        if (in_array($code, HrmsAdPortalAccess::AD_I_EMPLOYMENT_TYPE_CODES, true)
            || in_array($canonical, HrmsAdPortalAccess::AD_I_EMPLOYMENT_TYPE_CODES, true)) {
            $roles[] = 'HRMS_AD_I';
        }

        if (in_array($code, HrmsAdPortalAccess::AD_II_EMPLOYMENT_TYPE_CODES, true)
            || in_array($canonical, HrmsAdPortalAccess::AD_II_EMPLOYMENT_TYPE_CODES, true)) {
            $roles[] = 'HRMS_AD_II';
        }

        return array_values(array_unique($roles));
    }

    /**
     * @param  list<string>  $roleCodes
     * @return list<string>
     */
    private static function roleUserEmails(array $roleCodes): array
    {
        if ($roleCodes === [] || ! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return [];
        }

        $sid = Hrms::systemId();
        $roleIds = SysRole::query()
            ->where('systemId', $sid)
            ->whereIn('roleCode', $roleCodes)
            ->pluck('roleId')
            ->all();

        if ($roleIds === []) {
            return [];
        }

        $uids = SysUserRole::query()
            ->where('systemId', $sid)
            ->where('isActive', 1)
            ->whereIn('roleId', $roleIds)
            ->where(function ($q): void {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            })
            ->pluck('uid')
            ->unique()
            ->filter()
            ->all();

        if ($uids === []) {
            return [];
        }

        $emails = [];
        foreach (User::query()->whereIn('loginId', $uids)->pluck('email') as $raw) {
            $normalized = self::normalizeEmail((string) $raw);
            if ($normalized !== null) {
                $emails[$normalized] = $normalized;
            }
        }

        return array_values($emails);
    }

    private static function normalizeEmail(string $value): ?string
    {
        $value = strtolower(trim($value));

        return ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL))
            ? $value
            : null;
    }
}
