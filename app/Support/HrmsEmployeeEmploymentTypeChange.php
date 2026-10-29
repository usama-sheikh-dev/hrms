<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use Carbon\Carbon;

/**
 * Shared helpers for Actions ? Change of Employment Type (mirrors Employment Detail on create).
 */
final class HrmsEmployeeEmploymentTypeChange
{
    /**
     * Clear fields that do not apply to the selected employment type.
     * Form-only term inputs (months/days/expiry snapshots) are stripped before persist.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function scrubUnusedFields(array $data): array
    {
        $typeId = $data['employeeTypeId'] ?? null;

        if (! HrmsEmployeeForm::isRegularEmploymentType($typeId)
            && ! HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $data['governmentServiceEntryDate'] = null;
            $data['previousDepartmentName'] = null;
            $data['previousDesignationWithBps'] = null;
        }

        if (! HrmsEmployeeForm::isRegularEmploymentType($typeId)) {
            $data['quotaId'] = null;
        }

        if (! HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $data['initialDeputationPeriodMonths'] = null;
            $data['deputationCompletionDate'] = null;
            $data['firstTimePostingInNavttc'] = null;
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        } elseif (($data['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        }

        // Project-scoped types (PSDP / SPPS / Short Term) keep projectId; others clear it.
        $data['contractScheme'] = null;
        if (! HrmsEmployeeForm::usesProjectDesignations($typeId)) {
            $data['projectId'] = null;
        }

        if (
            ! HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($typeId)
        ) {
            unset($data['resourcePersonTermDays'], $data['resourcePersonExpiryDate']);
        } else {
            if (! filled($data['resourcePersonTermDays'] ?? null)) {
                $data['resourcePersonTermDays'] = 89;
            }

            if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
                $data['designationId'] = HrmsEmployeeForm::resourcePersonDesignationId();
            }
        }

        unset($data['payScaleGrade']);

        return $data;
    }

    /**
     * Recompute derived dates / duration from form state (dates as Y-m-d).
     * Form-only keys (contractInitialExpiryDate, resourcePersonExpiryDate, months/days) may be set for UI.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    public static function syncDerivedFields(array $form, mixed $dateOfBirth = null): array
    {
        $typeId = $form['employeeTypeId'] ?? null;
        $joining = self::parseDate($form['joiningDate'] ?? null);
        $dob = self::parseDate($dateOfBirth);

        if (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
            $months = filled($form['initialContractPeriodMonths'] ?? null)
                ? (int) $form['initialContractPeriodMonths']
                : null;
            $form['contractInitialExpiryDate'] = ($joining && $months && $months > 0)
                ? $joining->copy()->addMonths($months)->toDateString()
                : null;
            $form['dateOfRetirement'] = $form['contractInitialExpiryDate'];
        }

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $months = filled($form['initialDeputationPeriodMonths'] ?? null)
                ? (int) $form['initialDeputationPeriodMonths']
                : 36;
            if (! filled($form['deputationCompletionDate'] ?? null) && $joining && $months > 0) {
                $form['deputationCompletionDate'] = $joining->copy()->addMonths($months)->toDateString();
            }
        }

        if (
            HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)
            || HrmsEmployeeForm::isShortTermEmploymentType($typeId)
        ) {
            $days = filled($form['resourcePersonTermDays'] ?? null)
                ? (int) $form['resourcePersonTermDays']
                : 89;
            $form['resourcePersonTermDays'] = $days;
            if ($joining && $days > 0) {
                $expiry = $joining->copy()->addDays($days)->toDateString();
                $form['resourcePersonExpiryDate'] = $expiry;
                $form['dateOfRetirement'] = $expiry;
                $form['duration'] = $days.' days from joining date';
            } else {
                $form['resourcePersonExpiryDate'] = null;
            }
        }

        $type = filled($typeId) ? HrmsEmployeeType::query()->find((int) $typeId) : null;
        if ($type instanceof HrmsEmployeeType) {
            $terms = HrmsEmployeeTypeTerms::resolve($type, $dob, $joining);
            if (HrmsEmployeeForm::isRegularEmploymentType($typeId)
                || HrmsEmployeeForm::isDeputationEmploymentType($typeId)
            ) {
                $ageYears = HrmsEmployeeForm::isRegularEmploymentType($typeId)
                    ? (int) ($type->retirementAgeYears ?: HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS)
                    : HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS;
                $form['dateOfRetirement'] = HrmsEmployeeTypeTerms::serviceRetirementDate($dob, $ageYears);
                $form['duration'] = HrmsEmployeeTypeTerms::remainingUntilLabel($form['dateOfRetirement'])
                    ?? $terms['duration'];
            } elseif (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
                $form['duration'] = $terms['duration'];
            }
        }

        return $form;
    }

    /**
     * Strip form-only term fields before mass-assignment on the employee.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function stripTermFormFields(array $data): array
    {
        unset(
            $data['initialContractPeriodMonths'],
            $data['contractInitialExpiryDate'],
            $data['contractExtensionMonths'],
            $data['contractExtendedFrom'],
            $data['contractExpiryDate'],
            $data['deputationExtensionYears'],
            $data['deputationExtendedFrom'],
            $data['deputationExpiryDate'],
            $data['resourcePersonTermDays'],
            $data['resourcePersonExpiryDate'],
            $data['payScaleGrade'],
            $data['quotaId'],
            $data['governmentServiceEntryDate'],
            $data['dateOfRetirement'],
            $data['previousDepartmentName'],
            $data['previousDesignationWithBps'],
            $data['initialDeputationPeriodMonths'],
            $data['deputationCompletionDate'],
            $data['firstTimePostingInNavttc'],
            $data['deputationTermNumber'],
            $data['deputationFileNo'],
            $data['projectId'],
            $data['contractScheme'],
            $data['duration'],
        );

        return $data;
    }

    public static function payScaleGradeForDesignation(mixed $designationId): ?string
    {
        if (! filled($designationId)) {
            return null;
        }

        $designation = HrmsDesignation::query()
            ->with('payScale:id,name')
            ->whereKey((int) $designationId)
            ->first(['id', 'payScaleId']);

        if (! $designation) {
            return null;
        }

        $label = $designation->payScaleLabel();

        return filled($label) ? (string) $label : null;
    }

    /**
     * @return array<string, string>
     */
    public static function payScaleOptionsForDesignation(mixed $designationId): array
    {
        $grade = self::payScaleGradeForDesignation($designationId);
        if (! filled($grade)) {
            return [];
        }

        return [$grade => $grade];
    }

    public static function canSelectDesignation(mixed $employeeTypeId, mixed $contractScheme, mixed $projectId): bool
    {
        if (HrmsEmployeeForm::isResourcePersonEmploymentType($employeeTypeId)) {
            return filled($employeeTypeId);
        }

        if (
            HrmsEmployeeForm::isRegularEmploymentType($employeeTypeId)
            || HrmsEmployeeForm::isDeputationEmploymentType($employeeTypeId)
        ) {
            return filled($employeeTypeId);
        }

        if (HrmsEmployeeForm::usesProjectDesignations($employeeTypeId)) {
            return filled($projectId);
        }

        if (HrmsEmployeeForm::isContractEmploymentType($employeeTypeId)
            || HrmsEmployeeForm::isShortTermEmploymentType($employeeTypeId)) {
            return filled($employeeTypeId);
        }

        return false;
    }

    private static function parseDate(mixed $value): ?Carbon
    {
        if (! filled($value)) {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->copy()->startOfDay();
        }

        $raw = trim((string) $value);

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $raw)->startOfDay();
            } catch (\Throwable) {
                // try next
            }
        }

        try {
            return Carbon::parse($raw)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
