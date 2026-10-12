<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeExtension;

/**
 * Writes initial / type-change extension history rows.
 * Current end date stays on hrms_employees.dateOfRetirement.
 */
final class HrmsEmployeeExtensionWriter
{
    /**
     * Record the initial term for contract / deputation / fixed-term types.
     *
     * @param  array<string, mixed>  $context
     */
    public static function recordInitialTerm(HrmsEmployee $employee, array $context = []): ?HrmsEmployeeExtension
    {
        $typeId = $employee->employeeTypeId;
        if (! filled($typeId)) {
            return null;
        }

        $isTermType = HrmsEmployeeForm::isDeputationEmploymentType($typeId)
            || HrmsEmployeeForm::isContractEmploymentType($typeId)
            || HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)
            || HrmsEmployeeForm::isShortTermEmploymentType($typeId);

        if (! $isTermType) {
            return null;
        }

        $periodFrom = $employee->joiningDate?->toDateString();
        $periodTo = null;

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $periodTo = $employee->deputationCompletionDate?->toDateString()
                ?? $employee->dateOfRetirement?->toDateString();
        } else {
            $periodTo = $employee->dateOfRetirement?->toDateString();
        }

        if (! filled($periodFrom) || ! filled($periodTo)) {
            return null;
        }

        return HrmsEmployeeExtension::query()->create([
            'employeeId' => (int) $employee->getKey(),
            'employeeTypeId' => (int) $typeId,
            'periodFrom' => $periodFrom,
            'periodTo' => $periodTo,
            'extensionFrom' => null,
            'extensionTo' => null,
            'status' => 'active',
            'context' => array_merge(['source' => 'initial_term'], $context),
        ]);
    }

    /**
     * Latest known end from extension history (extensionTo preferred over periodTo).
     */
    public static function latestEndDate(HrmsEmployee $employee): ?string
    {
        $period = HrmsEmployeeExtension::query()
            ->where('employeeId', (int) $employee->getKey())
            ->orderByDesc('id')
            ->first(['extensionTo', 'periodTo']);

        if (! $period) {
            return null;
        }

        if ($period->extensionTo) {
            return $period->extensionTo->toDateString();
        }

        return $period->periodTo?->toDateString();
    }
}
