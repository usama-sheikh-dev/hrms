<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDeputation;
use App\Models\HrmsEmployee;
use App\Support\HrmsOfficeScope;

/**
 * Syncs the employment-form Deputation fields onto hrms_deputations
 * (same shape as Actions → More → Deputation).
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

        $parentOffice = trim((string) ($form['previousDepartmentName'] ?? ''));
        $parentDesignation = trim((string) ($form['previousDesignationWithBps'] ?? ''));
        $designationId = (int) ($form['designationId'] ?? $employee->designationId ?? 0);
        $joining = self::toStorageDate($form['joiningDate'] ?? $employee->joiningDate);
        $years = filled($form['initialDeputationPeriodYears'] ?? null)
            ? (int) $form['initialDeputationPeriodYears']
            : (int) ($employee->initialDeputationPeriodYears ?? 0);

        if ($parentOffice === '' || $parentDesignation === '' || $designationId < 1 || ! filled($joining) || $years < 1) {
            return null;
        }

        $firstTime = (string) ($form['firstTimePostingInNavttc'] ?? $employee->firstTimePostingInNavttc ?? 'yes');
        $extensionYears = filled($form['deputationExtensionYears'] ?? null)
            ? (int) $form['deputationExtensionYears']
            : null;
        $extendedFrom = self::toStorageDate($form['deputationExtendedFrom'] ?? null);
        $expiry = self::toStorageDate($form['deputationExpiryDate'] ?? null);

        $payload = [
            'parentOffice' => $parentOffice,
            'parentOfficeDesignation' => $parentDesignation,
            'parentOfficePayScale' => filled($form['parentOfficePayScale'] ?? null)
                ? trim((string) $form['parentOfficePayScale'])
                : null,
            'occupationalGroupCtp' => filled($form['occupationalGroupCtp'] ?? null)
                ? trim((string) $form['occupationalGroupCtp'])
                : null,
            'dateOfEntryIntoGovtService' => self::toStorageDate(
                $form['governmentServiceEntryDate'] ?? $employee->governmentServiceEntryDate
            ),
            'dateOfSuperannuation' => self::toStorageDate(
                $form['dateOfRetirement'] ?? $employee->dateOfRetirement
            ),
            'initialDeputationPeriodYears' => $years,
            'dateOfJoiningInNavttc' => $joining,
            'dateOfCompletionOfDeputation' => self::toStorageDate(
                $form['deputationCompletionDate'] ?? $employee->deputationCompletionDate
            ),
            'deputationAgainstDesignationId' => $designationId,
            'payScaleInNavttc' => filled($form['payScaleGrade'] ?? null)
                ? HrmsPayScaleGrades::normalize((string) $form['payScaleGrade'])
                : HrmsPayScaleGrades::normalize((string) ($employee->payScaleGrade ?? '')),
            'firstTimePostingInNavttc' => $firstTime,
            'deputationTermNumber' => $firstTime === 'no'
                ? ($form['deputationTermNumber'] ?? $employee->deputationTermNumber)
                : null,
            'deputationFileNo' => $firstTime === 'no'
                ? ($form['deputationFileNo'] ?? $employee->deputationFileNo)
                : null,
            'extensionFurtherPeriodYears' => $extensionYears,
            'extendedWithEffectFrom' => $extendedFrom,
            'dateOfExpiryOfDeputation' => $expiry,
            'status' => filled($extensionYears) || filled($extendedFrom) ? 'extended' : 'active',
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

        $officePath = HrmsEmployeeReportFilterCatalog::officePathLabel($employee);
        $latestPostingPlace = '';
        $latestPosting = $employee->postings()->reorder()->orderByDesc('id')->first();
        if ($latestPosting) {
            $latestPostingPlace = trim((string) (HrmsOfficeScope::label($latestPosting->officeScope) ?? ''));
            if ($latestPostingPlace === '—') {
                $latestPostingPlace = '';
            }
        }
        $latestParentOffice = filled($latest->parentOffice) ? trim((string) $latest->parentOffice) : '';
        if ($latestParentOffice !== '' && (
            $latestParentOffice === $officePath
            || ($latestPostingPlace !== '' && $latestParentOffice === $latestPostingPlace)
        )) {
            $latestParentOffice = '';
        }

        if (! filled($data['previousDepartmentName'] ?? null) && $latestParentOffice !== '') {
            $data['previousDepartmentName'] = $latestParentOffice;
        }

        $payScale = HrmsPayScaleGrades::normalize(
            (string) ($employee->payScaleGrade ?: $employee->designation?->payScaleLabel() ?: '')
        ) ?? '';
        $designationName = trim((string) ($employee->designation?->name ?? ''));
        $currentDesignationLabel = $designationName !== ''
            ? ($payScale !== '' ? $designationName.' ('.$payScale.')' : $designationName)
            : '';
        $latestParentDesignation = filled($latest->parentOfficeDesignation)
            ? trim((string) $latest->parentOfficeDesignation)
            : '';
        if ($latestParentDesignation !== '' && $currentDesignationLabel !== ''
            && $latestParentDesignation === $currentDesignationLabel
        ) {
            $latestParentDesignation = '';
        }

        if (! filled($data['previousDesignationWithBps'] ?? null) && $latestParentDesignation !== '') {
            $data['previousDesignationWithBps'] = $latestParentDesignation;
        }

        $data['parentOfficePayScale'] = (string) ($latest->parentOfficePayScale ?: ($data['parentOfficePayScale'] ?? ''));
        $data['occupationalGroupCtp'] = (string) ($latest->occupationalGroupCtp ?: ($data['occupationalGroupCtp'] ?? ''));

        if (filled($latest->extensionFurtherPeriodYears)) {
            $data['deputationExtensionYears'] = (int) $latest->extensionFurtherPeriodYears;
        }
        if ($latest->extendedWithEffectFrom) {
            $data['deputationExtendedFrom'] = $latest->extendedWithEffectFrom->format('d-m-Y');
        }
        if ($latest->dateOfExpiryOfDeputation) {
            $data['deputationExpiryDate'] = $latest->dateOfExpiryOfDeputation->format('d-m-Y');
        }

        return $data;
    }

    private static function toStorageDate(mixed $value): ?string
    {
        return HrmsEmployeeForm::toStorageDate($value);
    }
}
