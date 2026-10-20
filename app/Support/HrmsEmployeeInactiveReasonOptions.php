<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Models\HrmsInactiveReason;

/**
 * Thin helpers over {@see HrmsInactiveReason} — all option data comes from the database.
 */
final class HrmsEmployeeInactiveReasonOptions
{
    /**
     * @return array<int|string, string> id => name
     */
    public static function options(): array
    {
        return HrmsInactiveReason::selectOptions();
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function checkboxOptions(): array
    {
        return HrmsInactiveReason::checkboxOptions();
    }

    /**
     * @return list<string>
     */
    public static function knownStoredLabels(): array
    {
        return HrmsInactiveReason::knownStoredLabels();
    }

    public static function label(int|string|null $id): string
    {
        return HrmsInactiveReason::labelForId($id);
    }

    public static function isValidId(int|string|null $id): bool
    {
        return HrmsInactiveReason::isValidId($id);
    }

    public static function requiresOtherDetail(int|string|null $id): bool
    {
        return (bool) HrmsInactiveReason::findActiveById($id ?? '')?->requiresOtherDetail;
    }

    public static function requiresDeputation(int|string|null $id): bool
    {
        return (bool) HrmsInactiveReason::findActiveById($id ?? '')?->requiresDeputation;
    }

    public static function employeeIsOnDeputation(HrmsEmployee $employee): bool
    {
        if (HrmsEmployeeForm::isDeputationEmploymentType($employee->employeeTypeId)) {
            return true;
        }

        return $employee->deputationOuts()
            ->whereIn('status', ['active', 'extended'])
            ->exists();
    }

    public static function resolveStoredReason(int|string $id, ?string $otherDetail = null): string
    {
        if (self::requiresOtherDetail($id)) {
            return trim((string) $otherDetail);
        }

        return self::label($id);
    }
}
