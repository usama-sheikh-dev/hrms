<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Contract / deputation / fixed-term period expiry reminders (not regular retirement).
 */
final class HrmsPeriodExpiry
{
    public const KIND_DEPUTATION = 'deputation';

    public const KIND_CONTRACT = 'contract';

    public const KIND_SHORT_TERM = 'short_term';

    public const KIND_RESOURCE_PERSON = 'resource_person';

    /**
     * @return list<int>
     */
    public static function milestonesForKind(string $kind): array
    {
        $config = config('hrms_notifications.period_expiry.milestones', []);

        $days = match ($kind) {
            self::KIND_DEPUTATION => $config['deputation'] ?? [90, 30, 15],
            default => $config['contract'] ?? [30, 15, 7],
        };

        $days = array_values(array_unique(array_map('intval', (array) $days)));
        rsort($days, SORT_NUMERIC);

        return array_values(array_filter($days, static fn (int $d): bool => $d > 0));
    }

    public static function resolveKind(HrmsEmployee $employee): ?string
    {
        $typeId = $employee->employeeTypeId;

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            return self::KIND_DEPUTATION;
        }

        if (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
            return self::KIND_CONTRACT;
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            return self::KIND_SHORT_TERM;
        }

        if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
            return self::KIND_RESOURCE_PERSON;
        }

        return null;
    }

    public static function kindLabel(string $kind): string
    {
        return match ($kind) {
            self::KIND_DEPUTATION => 'Deputation',
            self::KIND_CONTRACT => 'Contract',
            self::KIND_SHORT_TERM => 'Short-term engagement',
            self::KIND_RESOURCE_PERSON => 'Resource person term',
            default => 'Employment period',
        };
    }

    /**
     * Term end date for expiry alerts — never DOB-based retirement age.
     */
    public static function resolveEndDate(HrmsEmployee $employee): ?Carbon
    {
        $kind = self::resolveKind($employee);
        if ($kind === null) {
            return null;
        }

        if ($kind === self::KIND_DEPUTATION) {
            $parsed = self::asCarbon($employee->deputationCompletionDate)
                ?? self::asCarbon($employee->dateOfRetirement)
                ?? self::asCarbon(HrmsEmployeeAppointmentPeriodWriter::latestEndDate($employee));

            return $parsed;
        }

        return self::asCarbon($employee->dateOfRetirement)
            ?? self::asCarbon(HrmsEmployeeAppointmentPeriodWriter::latestEndDate($employee));
    }

    /**
     * Smallest unmet milestone where remaining days ≤ milestone (catch-up safe).
     */
    public static function nextMilestoneToSend(int $daysRemaining, array $milestones, array $alreadySentMilestones): ?int
    {
        if ($daysRemaining < 0) {
            return null;
        }

        $eligible = [];
        foreach ($milestones as $milestone) {
            $m = (int) $milestone;
            if ($m > 0 && $daysRemaining <= $m && ! in_array($m, $alreadySentMilestones, true)) {
                $eligible[] = $m;
            }
        }

        if ($eligible === []) {
            return null;
        }

        return min($eligible);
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
