<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use Carbon\Carbon;
use Carbon\CarbonInterface;

final class HrmsEmployeeTypeTerms
{
    public const BASIS_DOB_RETIREMENT_AGE = 'dob_retirement_age';

    public const BASIS_JOINING_DURATION = 'joining_duration';

    public const SERVICE_RETIREMENT_AGE_YEARS = 60;

    /**
     * @return array{duration: ?string, dateOfRetirement: ?string, helperText: ?string}
     */
    public static function resolveForEmployee(HrmsEmployee $employee): array
    {
        $type = $employee->employeeType;
        $helperText = $type instanceof HrmsEmployeeType && filled($type->employeeTypeNotes)
            ? (string) $type->employeeTypeNotes
            : null;

        if ($employee->dateOfRetirement) {
            return [
                'duration' => self::formatRemainingUntil($employee->dateOfRetirement),
                'dateOfRetirement' => $employee->dateOfRetirement->toDateString(),
                'helperText' => $helperText,
            ];
        }

        if (! $type instanceof HrmsEmployeeType) {
            return [
                'duration' => $employee->duration,
                'dateOfRetirement' => null,
                'helperText' => null,
            ];
        }

        return self::resolve($type, $employee->dateOfBirth, $employee->joiningDate);
    }

    public static function serviceRetirementDate(
        CarbonInterface|string|null $dateOfBirth,
        ?int $retirementAgeYears = null,
    ): ?string {
        $dob = self::parseDate($dateOfBirth);
        if (! $dob) {
            return null;
        }

        $years = $retirementAgeYears && $retirementAgeYears > 0
            ? $retirementAgeYears
            : self::SERVICE_RETIREMENT_AGE_YEARS;

        return $dob->copy()->addYears($years)->toDateString();
    }

    public static function remainingUntilLabel(CarbonInterface|string|null $endDate): ?string
    {
        $end = self::parseDate($endDate);
        if (! $end) {
            return null;
        }

        return self::formatRemainingUntil($end);
    }

    /**
     * @return array{duration: ?string, dateOfRetirement: ?string, helperText: ?string}
     */
    public static function resolve(
        HrmsEmployeeType $type,
        CarbonInterface|string|null $dateOfBirth = null,
        CarbonInterface|string|null $joiningDate = null,
    ): array {
        $dob = self::parseDate($dateOfBirth);
        $joining = self::parseDate($joiningDate);
        $helperText = filled($type->employeeTypeNotes) ? (string) $type->employeeTypeNotes : null;
        $dateOfRetirement = null;
        $duration = null;

        if ($type->calculationBasis === self::BASIS_DOB_RETIREMENT_AGE && $type->retirementAgeYears) {
            if ($dob) {
                $retirement = $dob->copy()->addYears((int) $type->retirementAgeYears);
                $dateOfRetirement = $retirement->toDateString();
                $duration = self::formatRemainingUntil($retirement);
            } else {
                $duration = sprintf('Till age %d (enter date of birth)', (int) $type->retirementAgeYears);
            }
        } elseif ($type->calculationBasis === self::BASIS_JOINING_DURATION) {
            if ($joining) {
                $end = self::endDateFromJoining($type, $joining);
                $dateOfRetirement = $end->toDateString();
                $duration = self::formatRemainingUntil($end);
            } else {
                $duration = self::formatTermFromJoining($type);
            }
        } else {
            $duration = self::formatTermFromJoining($type);
        }

        return [
            'duration' => $duration,
            'dateOfRetirement' => $dateOfRetirement,
            'helperText' => $helperText,
        ];
    }

    public static function endDateFieldLabel(?int $employeeTypeId): string
    {
        if (! filled($employeeTypeId)) {
            return 'End date';
        }

        $type = HrmsEmployeeType::query()->find($employeeTypeId);

        if ($type?->calculationBasis === self::BASIS_DOB_RETIREMENT_AGE) {
            return 'End date (from date of birth till age 60)';
        }

        return 'End date (from joining date)';
    }

    private static function endDateFromJoining(HrmsEmployeeType $type, Carbon $joining): Carbon
    {
        $end = $joining->copy();

        if ($type->durationYears) {
            $end = $end->addYears((int) $type->durationYears);
        }
        if ($type->durationMonths) {
            $end = $end->addMonths((int) $type->durationMonths);
        }
        if ($type->durationDays) {
            $end = $end->addDays((int) $type->durationDays);
        }

        return $end;
    }

    private static function formatRemainingUntil(CarbonInterface $endDate): string
    {
        $today = now()->startOfDay();
        $end = Carbon::instance($endDate)->startOfDay();

        if ($end->lte($today)) {
            return '0 days remaining';
        }

        $years = (int) $today->diffInYears($end, false);
        if ($years >= 1) {
            $months = (int) $today->copy()->addYears($years)->diffInMonths($end, false);
            if ($months >= 1) {
                return sprintf(
                    '%d year%s %d month%s remaining',
                    $years,
                    $years === 1 ? '' : 's',
                    $months,
                    $months === 1 ? '' : 's',
                );
            }

            return $years.' year'.($years === 1 ? '' : 's').' remaining';
        }

        $months = (int) $today->diffInMonths($end, false);
        if ($months >= 1) {
            return $months.' month'.($months === 1 ? '' : 's').' remaining';
        }

        $days = (int) $today->diffInDays($end, false);

        return $days.' day'.($days === 1 ? '' : 's').' remaining';
    }

    private static function formatTermFromJoining(HrmsEmployeeType $type): ?string
    {
        $parts = [];

        if ($type->durationYears) {
            $parts[] = $type->durationYears.' year'.($type->durationYears === 1 ? '' : 's');
        }
        if ($type->durationMonths) {
            $parts[] = $type->durationMonths.' month'.($type->durationMonths === 1 ? '' : 's');
        }
        if ($type->durationDays) {
            $parts[] = $type->durationDays.' day'.($type->durationDays === 1 ? '' : 's');
        }

        if ($parts === []) {
            $term = filled($type->durationLabel) ? (string) $type->durationLabel : 'As per appointment rules';
        } else {
            $term = implode(', ', $parts);
            if ($type->isExtendable) {
                $term .= $type->maxExtensionYears
                    ? sprintf(' (extendable up to %d years)', (int) $type->maxExtensionYears)
                    : ' (extendable)';
            }
        }

        return $term.' from joining date';
    }

    private static function parseDate(CarbonInterface|string|null $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $value)->startOfDay();
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
