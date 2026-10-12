<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDeputation;
use App\Models\HrmsEmployee;

/**
 * Syncs employment-form Deputation fields onto hrms_deputations
 * (same simplified shape as Actions → Deputation).
 */
final class HrmsEmployeeDeputationWriter
{
    /**
     * @param  array<string, mixed>  $form
     */
    public static function syncFromEmployeeForm(HrmsEmployee $employee, array $form): ?HrmsDeputation
    {
        if (! HrmsEmployeeForm::isDeputationEmploymentType($employee->employeeTypeId ?? $form['employeeTypeId'] ?? null)) {
            return null;
        }

        $borrowingDepartment = trim((string) ($form['previousDepartmentName'] ?? $employee->previousDepartmentName ?? ''));
        $designationName = trim((string) (
            $form['previousDesignationWithBps']
            ?? $employee->previousDesignationWithBps
            ?? $employee->designation?->name
            ?? ''
        ));
        $payScale = HrmsPayScaleGrades::normalize(
            (string) ($form['payScaleGrade'] ?? $employee->payScaleGrade ?? $employee->designation?->payScaleLabel() ?? '')
        ) ?? '';
        $startDate = self::toStorageDate($form['joiningDate'] ?? $employee->joiningDate);
        $years = filled($form['initialDeputationPeriodYears'] ?? null)
            ? (int) $form['initialDeputationPeriodYears']
            : (int) ($employee->initialDeputationPeriodYears ?? 0);
        $endDate = self::toStorageDate($form['deputationCompletionDate'] ?? $employee->deputationCompletionDate);

        if ($borrowingDepartment === '' || $designationName === '' || $payScale === '' || ! filled($startDate) || $years < 1) {
            return null;
        }

        if (! filled($endDate)) {
            try {
                $endDate = \Illuminate\Support\Carbon::parse($startDate)->addYears($years)->toDateString();
            } catch (\Throwable) {
                $endDate = null;
            }
        }

        if (! filled($endDate)) {
            return null;
        }

        $payload = [
            'borrowingDepartment' => $borrowingDepartment,
            'payScale' => $payScale,
            'designation' => $designationName,
            'deputationPeriodYears' => $years,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'status' => 'active',
        ];

        $latest = $employee->deputations()->reorder()->orderByDesc('id')->first();

        if ($latest instanceof HrmsDeputation) {
            $latest->fill($payload);
            $latest->save();

            return $latest->refresh();
        }

        return HrmsDeputation::query()->create(array_merge($payload, [
            'employeeId' => (int) $employee->getKey(),
        ]));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function hydrateFormFromLatest(HrmsEmployee $employee, array $data): array
    {
        $latest = $employee->deputations()->reorder()->orderByDesc('id')->first();
        if (! $latest instanceof HrmsDeputation) {
            return $data;
        }

        if (! filled($data['previousDepartmentName'] ?? null) && filled($latest->borrowingDepartment)) {
            $data['previousDepartmentName'] = trim((string) $latest->borrowingDepartment);
        }

        if (! filled($data['previousDesignationWithBps'] ?? null) && filled($latest->designation)) {
            $data['previousDesignationWithBps'] = trim((string) $latest->designation);
        }

        if (! filled($data['payScaleGrade'] ?? null) && filled($latest->payScale)) {
            $data['payScaleGrade'] = (string) $latest->payScale;
        }

        if (! filled($data['initialDeputationPeriodYears'] ?? null) && filled($latest->deputationPeriodYears)) {
            $data['initialDeputationPeriodYears'] = (int) $latest->deputationPeriodYears;
        }

        if (! filled($data['deputationCompletionDate'] ?? null) && $latest->endDate) {
            $data['deputationCompletionDate'] = $latest->endDate->format('d-m-Y');
        }

        return $data;
    }

    private static function toStorageDate(mixed $value): ?string
    {
        return HrmsEmployeeForm::toStorageDate($value);
    }
}
