<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeExtension;
use Carbon\Carbon;

/**
 * Extension helpers. Appointment/base end dates stay on hrms_employees;
 * current end prefers a non-expired extension when one exists.
 */
final class HrmsEmployeeExtensionWriter
{
    /**
     * @deprecated Initial terms are no longer written to hrms_employee_extensions.
     *             Base appointment dates live on the employee record only.
     *
     * @param  array<string, mixed>  $context
     */
    public static function recordInitialTerm(HrmsEmployee $employee, array $context = []): ?HrmsEmployeeExtension
    {
        return null;
    }

    /**
     * Base appointment end from the employee table (by employment type).
     */
    public static function baseEndDate(HrmsEmployee $employee): ?string
    {
        $typeId = $employee->employeeTypeId;

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            return $employee->deputationCompletionDate?->toDateString()
                ?? $employee->dateOfRetirement?->toDateString();
        }

        return $employee->dateOfRetirement?->toDateString();
    }

    /**
     * Latest extension end that is still current (extensionTo >= today).
     */
    public static function activeExtensionEndDate(HrmsEmployee $employee): ?string
    {
        $today = Carbon::today()->toDateString();

        $row = HrmsEmployeeExtension::query()
            ->where('employeeId', (int) $employee->getKey())
            ->whereNotNull('extensionTo')
            ->whereDate('extensionTo', '>=', $today)
            ->orderByDesc('extensionTo')
            ->orderByDesc('id')
            ->first(['extensionTo']);

        return $row?->extensionTo?->toDateString();
    }

    /**
     * Current employment end: active (non-expired) extension, else employee base end.
     */
    public static function resolveCurrentEndDate(HrmsEmployee $employee): ?string
    {
        return self::activeExtensionEndDate($employee)
            ?? self::baseEndDate($employee);
    }

    /**
     * Latest known extension end (any status / expiry). Prefer for history fallbacks.
     */
    public static function latestEndDate(HrmsEmployee $employee): ?string
    {
        $row = HrmsEmployeeExtension::query()
            ->where('employeeId', (int) $employee->getKey())
            ->whereNotNull('extensionTo')
            ->orderByDesc('extensionTo')
            ->orderByDesc('id')
            ->first(['extensionTo']);

        return $row?->extensionTo?->toDateString();
    }

    /**
     * End date from start + months (same rule as contract initial expiry).
     */
    public static function endDateFromStartAndMonths(mixed $startDate, int $months): ?string
    {
        if ($months < 1 || ! filled($startDate)) {
            return null;
        }

        try {
            return Carbon::parse((string) $startDate)->startOfDay()->addMonths($months)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
