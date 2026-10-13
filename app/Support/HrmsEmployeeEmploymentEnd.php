<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Remaining employment / contract term for employee list display and alerts.
 */
final class HrmsEmployeeEmploymentEnd
{
    /** Day-based types (contract / short term / resource person): red at ≤15 days. */
    public const WARNING_DAYS = 15;

    /** Regular / Deputation: red at ≤15 months remaining. */
    public const WARNING_MONTHS = 15;

    /** Regular / Deputation: show years when remaining is more than this many months. */
    public const YEARS_DISPLAY_THRESHOLD_MONTHS = 20;

    /**
     * @return array{
     *     endDate: ?Carbon,
     *     daysRemaining: ?int,
     *     label: string,
     *     unit: 'years'|'months'|'days'|null,
     *     isExpiringSoon: bool,
     *     isExpired: bool,
     *     badgeClasses: ?string
     * }
     */
    public static function summarize(HrmsEmployee $employee): array
    {
        return self::summarizeUntil(
            self::resolveEndDate($employee),
            self::displayUnit($employee),
        );
    }

    /**
     * Remaining time until an explicit end date (e.g. deputation expiry on Deputation Out list).
     *
     * @return array{
     *     endDate: ?Carbon,
     *     daysRemaining: ?int,
     *     label: string,
     *     unit: 'years'|'months'|'days'|null,
     *     isExpiringSoon: bool,
     *     isExpired: bool,
     *     badgeClasses: ?string
     * }
     */
    public static function summarizeUntil(mixed $endDate, string $displayUnit = 'months'): array
    {
        $parsed = self::asCarbon($endDate);

        if (! $parsed) {
            return [
                'endDate' => null,
                'daysRemaining' => null,
                'label' => '—',
                'unit' => null,
                'isExpiringSoon' => false,
                'isExpired' => false,
                'badgeClasses' => null,
            ];
        }

        $today = now()->startOfDay();
        $end = $parsed->copy()->startOfDay();
        $daysRemaining = (int) $today->diffInDays($end, false);
        $isExpired = $daysRemaining < 0;
        $baseUnit = $displayUnit === 'days' ? 'days' : 'months';

        if ($isExpired) {
            return [
                'endDate' => $end,
                'daysRemaining' => $daysRemaining,
                'label' => 'Ended',
                'unit' => $baseUnit,
                'isExpiringSoon' => false,
                'isExpired' => true,
                'badgeClasses' => self::badgeClasses(true, false),
            ];
        }

        if ($baseUnit === 'months') {
            $months = max(0, (int) $today->diffInMonths($end, false));
            $isExpiringSoon = $months <= self::WARNING_MONTHS;

            if ($months < 1) {
                $label = $daysRemaining.' day'.($daysRemaining === 1 ? '' : 's');
                $unit = 'days';
            } elseif ($months > self::YEARS_DISPLAY_THRESHOLD_MONTHS) {
                $label = self::formatYearsLabel($months);
                $unit = 'years';
            } else {
                $label = $months.' month'.($months === 1 ? '' : 's');
                $unit = 'months';
            }

            return [
                'endDate' => $end,
                'daysRemaining' => $daysRemaining,
                'label' => $label,
                'unit' => $unit,
                'isExpiringSoon' => $isExpiringSoon,
                'isExpired' => false,
                'badgeClasses' => self::badgeClasses(false, $isExpiringSoon),
            ];
        }

        $isExpiringSoon = $daysRemaining <= self::WARNING_DAYS;
        $label = max(0, $daysRemaining).' day'.($daysRemaining === 1 ? '' : 's');

        return [
            'endDate' => $end,
            'daysRemaining' => $daysRemaining,
            'label' => $label,
            'unit' => 'days',
            'isExpiringSoon' => $isExpiringSoon,
            'isExpired' => false,
            'badgeClasses' => self::badgeClasses(false, $isExpiringSoon),
        ];
    }

    /**
     * Status-style badge: green while time remains; red when ended or near completion.
     */
    public static function badgeClasses(bool $isExpired, bool $isExpiringSoon): string
    {
        if ($isExpired || $isExpiringSoon) {
            return 'badge bg-danger/10 text-danger';
        }

        return 'badge bg-success/10 text-success';
    }

    public static function resolveEndDate(HrmsEmployee $employee): ?Carbon
    {
        // Active (non-expired) extension wins over employee base end.
        $fromExtension = self::asCarbon(HrmsEmployeeExtensionWriter::activeExtensionEndDate($employee));
        if ($fromExtension) {
            return $fromExtension;
        }

        // Type base end on the employee record (not updated by Extension saves).
        $base = self::asCarbon(HrmsEmployeeExtensionWriter::baseEndDate($employee));
        if ($base) {
            return $base;
        }

        // Regular / Deputation fallback when base end is blank: DOB + retirement age.
        if (HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)
            || HrmsEmployeeForm::isDeputationEmploymentType($employee->employeeTypeId)
        ) {
            $ageYears = HrmsEmployeeForm::isRegularEmploymentType($employee->employeeTypeId)
                ? (int) ($employee->employeeType?->retirementAgeYears ?: HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS)
                : HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS;
            $fromDob = HrmsEmployeeTypeTerms::serviceRetirementDate($employee->dateOfBirth, $ageYears);
            $fromDobParsed = self::asCarbon($fromDob);
            if ($fromDobParsed) {
                return $fromDobParsed;
            }
        }

        return self::asCarbon(HrmsEmployeeExtensionWriter::latestEndDate($employee));
    }

    /**
     * Regular + Deputation → months (may display as years); Contract / Short Term / Resource Person → days.
     */
    public static function displayUnit(HrmsEmployee $employee): string
    {
        $code = (string) ($employee->employeeType?->code ?? '');

        return match ($code) {
            'contract', 'contract_1', 'contract_2', 'contract_psdp', 'contract_spps', 'short_term_expert', 'resource_person' => 'days',
            default => 'months',
        };
    }

    private static function formatYearsLabel(int $months): string
    {
        $years = intdiv($months, 12);
        $remainderMonths = $months % 12;

        $parts = [
            $years.' year'.($years === 1 ? '' : 's'),
        ];

        if ($remainderMonths > 0) {
            $parts[] = $remainderMonths.' month'.($remainderMonths === 1 ? '' : 's');
        }

        return implode(' ', $parts);
    }

    private static function asCarbon(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        try {
            return Carbon::parse((string) $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
