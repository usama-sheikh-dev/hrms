<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use Carbon\CarbonInterface;

/**
 * Prefer type-detail tables with fallback to legacy hrms_employees columns (dual-write era).
 */
final class HrmsEmployeeTypeDetail
{
    public static function payScaleGrade(HrmsEmployee $employee): ?string
    {
        $code = HrmsEmployeeTypeCatalog::canonicalizeCode(
            HrmsEmployeeTypeCatalog::codeForTypeId($employee->employeeTypeId),
        );

        if ($code === HrmsEmployeeTypeCatalog::CODE_DEPUTATION) {
            $employee->loadMissing('deputationIn');
            $detailGrade = $employee->deputationIn?->payScaleInNavttc;
            if (filled($detailGrade)) {
                return (string) $detailGrade;
            }
        }

        return $employee->resolvedPayScaleGrade();
    }

    /**
     * Merge type-detail (and type-only virtual) fields into Employment Detail form state.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function hydrateFormData(HrmsEmployee $employee, array $data): array
    {
        $code = HrmsEmployeeTypeCatalog::canonicalizeCode(
            HrmsEmployeeTypeCatalog::codeForTypeId($employee->employeeTypeId),
        );
        $data = self::fillIfBlank($data, [
            'payScaleGrade' => self::payScaleGrade($employee),
        ]);

        return match ($code) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR => self::hydrateRegular($employee, $data),
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => self::hydrateDeputationIn($employee, $data),
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS => self::hydrateContractSpps($employee, $data),
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP => self::hydrateContractPsdp($employee, $data),
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => self::hydrateResourcePerson($employee, $data),
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => self::hydrateShortTerm($employee, $data),
            default => $data,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function hydrateRegular(HrmsEmployee $employee, array $data): array
    {
        $employee->loadMissing('regularDetail');
        $row = $employee->regularDetail;
        if (! $row) {
            return $data;
        }

        return self::fillIfBlank($data, [
            'governmentServiceEntryDate' => self::dateString($row->governmentServiceEntryDate),
            'quotaId' => $row->quotaId,
            'dateOfRetirement' => self::dateString($row->dateOfRetirement),
            'previousDepartmentName' => $row->previousDepartmentName,
            'previousDesignationWithBps' => $row->previousDesignationWithBps,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function hydrateDeputationIn(HrmsEmployee $employee, array $data): array
    {
        $employee->loadMissing('deputationIn');
        $row = $employee->deputationIn;

        return self::fillIfBlank($data, [
            'previousDepartmentName' => $row?->parentOffice,
            'previousDesignationWithBps' => $row?->parentOfficeDesignation,
            'parentOfficePayScale' => $row?->parentOfficePayScale,
            'occupationalGroupCtp' => $row?->occupationalGroupCtp,
            'governmentServiceEntryDate' => self::dateString($row?->governmentServiceEntryDate),
            'dateOfRetirement' => self::dateString($row?->dateOfRetirement),
            'initialDeputationPeriodYears' => $row?->initialDeputationPeriodYears,
            'deputationCompletionDate' => self::dateString($row?->deputationCompletionDate),
            'payScaleGrade' => $row?->payScaleInNavttc ?? $employee->resolvedPayScaleGrade(),
            'firstTimePostingInNavttc' => $row?->firstTimePostingInNavttc,
            'deputationTermNumber' => $row?->deputationTermNumber,
            'deputationFileNo' => $row?->deputationFileNo,
            'deputationExtensionYears' => $row?->extensionFurtherPeriodYears,
            'deputationExtendedFrom' => self::dateString($row?->extendedWithEffectFrom),
            'deputationExpiryDate' => self::dateString($row?->dateOfExpiryOfDeputation),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function hydrateContractSpps(HrmsEmployee $employee, array $data): array
    {
        $employee->loadMissing('contractSpps');
        $row = $employee->contractSpps;
        if (! $row) {
            return $data;
        }

        return self::fillIfBlank($data, [
            'initialContractPeriodMonths' => $row->initialContractPeriodMonths,
            'contractInitialExpiryDate' => self::dateString($row->contractInitialExpiryDate),
            'dateOfRetirement' => self::dateString($row->contractInitialExpiryDate),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function hydrateContractPsdp(HrmsEmployee $employee, array $data): array
    {
        $employee->loadMissing('contractPsdp');
        $row = $employee->contractPsdp;
        if (! $row) {
            return $data;
        }

        return self::fillIfBlank($data, [
            'projectId' => $row->projectId,
            'initialContractPeriodMonths' => $row->initialContractPeriodMonths,
            'contractInitialExpiryDate' => self::dateString($row->contractInitialExpiryDate),
            'dateOfRetirement' => self::dateString($row->contractInitialExpiryDate),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function hydrateResourcePerson(HrmsEmployee $employee, array $data): array
    {
        $employee->loadMissing('resourcePersonDetail');
        $row = $employee->resourcePersonDetail;
        if (! $row) {
            return $data;
        }

        return self::fillIfBlank($data, [
            'resourcePersonTermDays' => $row->termDays,
            'resourcePersonExpiryDate' => self::dateString($row->expiryDate),
            'dateOfRetirement' => self::dateString($row->expiryDate),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function hydrateShortTerm(HrmsEmployee $employee, array $data): array
    {
        $employee->loadMissing('shortTermDetail');
        $row = $employee->shortTermDetail;
        if (! $row) {
            return $data;
        }

        return self::fillIfBlank($data, [
            'projectId' => $row->projectId,
            'resourcePersonTermDays' => $row->termDays,
            'resourcePersonExpiryDate' => self::dateString($row->expiryDate),
            'dateOfRetirement' => self::dateString($row->expiryDate),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $fromDetail
     * @return array<string, mixed>
     */
    private static function fillIfBlank(array $data, array $fromDetail): array
    {
        foreach ($fromDetail as $key => $value) {
            if (! filled($data[$key] ?? null) && filled($value)) {
                $data[$key] = $value;
            }
        }

        return $data;
    }

    private static function dateString(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return filled($value) ? (string) $value : null;
    }
}
