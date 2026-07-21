<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPayScale;
use Carbon\Carbon;

/**
 * Shared helpers for Actions → Change of Employment Type (mirrors Employment Detail on create).
 */
final class HrmsEmployeeEmploymentTypeChange
{
    /**
     * Clear fields that do not apply to the selected employment type.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function scrubUnusedFields(array $data): array
    {
        $typeId = $data['employeeTypeId'] ?? null;

        if (! HrmsEmployeeForm::isRegularEmploymentType($typeId)) {
            $data['governmentServiceEntryDate'] = null;
            $data['quotaId'] = null;
            $data['previousDepartmentName'] = null;
            $data['previousDesignationWithBps'] = null;
        }

        if (! HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $data['initialDeputationPeriodYears'] = null;
            $data['deputationCompletionDate'] = null;
            $data['firstTimePostingInNavttc'] = null;
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        } elseif (($data['firstTimePostingInNavttc'] ?? null) !== 'no') {
            $data['deputationTermNumber'] = null;
            $data['deputationFileNo'] = null;
        }

        $data['deputationExtensionYears'] = null;
        $data['deputationExtendedFrom'] = null;
        $data['deputationExpiryDate'] = null;

        if (! HrmsEmployeeForm::isContractEmploymentType($typeId)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            $data['contractScheme'] = null;
            $data['positionProjectId'] = null;
            $data['initialContractPeriodMonths'] = null;
            $data['contractInitialExpiryDate'] = null;
        } elseif (HrmsEmployeeForm::isShortTermEmploymentType($typeId)) {
            $data['contractScheme'] = null;
            $data['initialContractPeriodMonths'] = null;
            $data['contractInitialExpiryDate'] = null;
        } elseif (($data['contractScheme'] ?? null) === 'spps') {
            $data['positionProjectId'] = null;
        } elseif (($data['contractScheme'] ?? null) !== 'psdp') {
            $data['contractScheme'] = null;
            $data['positionProjectId'] = null;
        }

        $data['contractExtensionMonths'] = null;
        $data['contractExtendedFrom'] = null;
        $data['contractExpiryDate'] = null;

        if (
            ! HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($typeId)
        ) {
            $data['resourcePersonTermDays'] = null;
            $data['resourcePersonExpiryDate'] = null;
        } else {
            if (! filled($data['resourcePersonTermDays'] ?? null)) {
                $data['resourcePersonTermDays'] = 89;
            }

            if (HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)) {
                $data['designationId'] = HrmsEmployeeForm::resourcePersonDesignationId();
                $data['payScaleId'] = null;
            }
        }

        if (
            ! HrmsEmployeeForm::isRegularEmploymentType($typeId)
            && ! HrmsEmployeeForm::isDeputationEmploymentType($typeId)
            && ! HrmsEmployeeForm::isContractEmploymentType($typeId)
            && ! HrmsEmployeeForm::isShortTermEmploymentType($typeId)
        ) {
            $data['payScaleId'] = null;
        }

        return $data;
    }

    /**
     * Recompute derived dates / duration from form state (dates as Y-m-d).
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
        }

        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $years = filled($form['initialDeputationPeriodYears'] ?? null)
                ? (int) $form['initialDeputationPeriodYears']
                : 3;
            $form['deputationCompletionDate'] = ($joining && $years > 0)
                ? $joining->copy()->addYears($years)->toDateString()
                : null;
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
            if (
                HrmsEmployeeForm::isRegularEmploymentType($typeId)
                || HrmsEmployeeForm::isDeputationEmploymentType($typeId)
            ) {
                $form['dateOfRetirement'] = $terms['dateOfRetirement'];
                $form['duration'] = $terms['duration'];
            } elseif (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
                $form['dateOfRetirement'] = $form['contractInitialExpiryDate'] ?? null;
                $form['duration'] = $terms['duration'];
            }
        }

        return $form;
    }

    public static function payScaleIdForDesignation(mixed $designationId): ?string
    {
        if (! filled($designationId)) {
            return null;
        }

        $designation = HrmsDesignation::query()
            ->whereKey((int) $designationId)
            ->first(['id', 'payScaleLabel', 'level']);

        if (! $designation) {
            return null;
        }

        $label = filled($designation->payScaleLabel)
            ? (string) $designation->payScaleLabel
            : (filled($designation->level) ? (string) $designation->level : null);

        $payScaleId = HrmsPayScale::findIdByPayScaleLabel($label);

        return $payScaleId !== null ? (string) $payScaleId : null;
    }

    /**
     * @return array<string, string>
     */
    public static function payScaleOptionsForDesignation(mixed $designationId): array
    {
        $payScaleId = self::payScaleIdForDesignation($designationId);
        if ($payScaleId === null) {
            return [];
        }

        $scale = HrmsPayScale::query()->find((int) $payScaleId);
        if (! $scale) {
            return [];
        }

        return [(string) $scale->id => (string) $scale->label];
    }

    public static function canSelectDesignation(mixed $employeeTypeId, mixed $contractScheme, mixed $projectId): bool
    {
        if (HrmsEmployeeForm::isResourcePersonEmploymentType($employeeTypeId)) {
            return false;
        }

        if (HrmsEmployeeForm::isShortTermEmploymentType($employeeTypeId)) {
            return filled($projectId);
        }

        if (
            HrmsEmployeeForm::isRegularEmploymentType($employeeTypeId)
            || HrmsEmployeeForm::isDeputationEmploymentType($employeeTypeId)
        ) {
            return filled($employeeTypeId);
        }

        if (HrmsEmployeeForm::isContractEmploymentType($employeeTypeId)) {
            if (HrmsEmployeeForm::isContractSpps($employeeTypeId, $contractScheme)) {
                return true;
            }

            return HrmsEmployeeForm::isContractPsdp($employeeTypeId, $contractScheme)
                && filled($projectId);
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
