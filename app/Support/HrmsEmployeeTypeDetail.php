<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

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

    public static function endDateString(HrmsEmployee $employee): ?string
    {
        $code = self::code($employee);

        return match ($code) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR => self::dateString(self::regular($employee)?->dateOfRetirement)
                ?? self::legacy($employee, 'dateOfRetirement'),
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => self::deputationCompletionDate($employee)
                ?? self::dateString(self::deputation($employee)?->dateOfRetirement)
                ?? self::legacy($employee, 'dateOfRetirement'),
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS => self::dateString(self::contractSpps($employee)?->contractInitialExpiryDate)
                ?? self::legacy($employee, 'dateOfRetirement'),
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP => self::dateString(self::contractPsdp($employee)?->contractInitialExpiryDate)
                ?? self::legacy($employee, 'dateOfRetirement'),
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => self::dateString(self::resourcePerson($employee)?->expiryDate)
                ?? self::legacy($employee, 'dateOfRetirement'),
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => self::dateString(self::shortTerm($employee)?->expiryDate)
                ?? self::legacy($employee, 'dateOfRetirement'),
            default => self::legacy($employee, 'dateOfRetirement'),
        };
    }

    public static function projectId(HrmsEmployee $employee): ?int
    {
        $value = match (self::code($employee)) {
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP => self::contractPsdp($employee)?->projectId,
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS => self::contractSpps($employee)?->projectId,
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => self::shortTerm($employee)?->projectId,
            default => null,
        };

        return filled($value) ? (int) $value : self::legacyInt($employee, 'projectId');
    }

    public static function quotaId(HrmsEmployee $employee): ?int
    {
        return self::regular($employee)?->quotaId !== null
            ? (int) self::regular($employee)->quotaId
            : self::legacyInt($employee, 'quotaId');
    }

    public static function governmentServiceEntryDate(HrmsEmployee $employee): ?string
    {
        return self::dateString(match (self::code($employee)) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR => self::regular($employee)?->governmentServiceEntryDate,
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => self::deputation($employee)?->governmentServiceEntryDate,
            default => null,
        }) ?? self::legacy($employee, 'governmentServiceEntryDate');
    }

    public static function previousDepartmentName(HrmsEmployee $employee): ?string
    {
        return match (self::code($employee)) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR => self::regular($employee)?->previousDepartmentName,
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => self::deputation($employee)?->parentOffice,
            default => null,
        } ?? self::legacy($employee, 'previousDepartmentName');
    }

    public static function previousDesignationWithBps(HrmsEmployee $employee): ?string
    {
        return match (self::code($employee)) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR => self::regular($employee)?->previousDesignationWithBps,
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => self::deputation($employee)?->parentOfficeDesignation,
            default => null,
        } ?? self::legacy($employee, 'previousDesignationWithBps');
    }

    public static function initialDeputationPeriodMonths(HrmsEmployee $employee): ?int
    {
        $value = self::deputation($employee)?->initialDeputationPeriodMonths;

        return filled($value)
            ? (int) $value
            : (self::legacyInt($employee, 'initialDeputationPeriodMonths')
                ?? self::legacyInt($employee, 'initialDeputationPeriodYears'));
    }

    /** @deprecated Use initialDeputationPeriodMonths */
    public static function initialDeputationPeriodYears(HrmsEmployee $employee): ?int
    {
        return self::initialDeputationPeriodMonths($employee);
    }

    public static function deputationCompletionDate(HrmsEmployee $employee): ?string
    {
        return self::dateString(self::deputation($employee)?->deputationCompletionDate)
            ?? self::legacy($employee, 'deputationCompletionDate');
    }

    public static function firstTimePostingInNavttc(HrmsEmployee $employee): ?string
    {
        return self::deputation($employee)?->firstTimePostingInNavttc
            ?? self::legacy($employee, 'firstTimePostingInNavttc');
    }

    public static function deputationTermNumber(HrmsEmployee $employee): ?string
    {
        return self::deputation($employee)?->deputationTermNumber
            ?? self::legacy($employee, 'deputationTermNumber');
    }

    public static function deputationFileNo(HrmsEmployee $employee): ?string
    {
        return self::deputation($employee)?->deputationFileNo
            ?? self::legacy($employee, 'deputationFileNo');
    }

    public static function durationLabel(HrmsEmployee $employee): ?string
    {
        $end = self::endDateString($employee);
        if (! filled($end) || ! filled($employee->joiningDate)) {
            return null;
        }

        try {
            $days = $employee->joiningDate->diffInDays(\Carbon\Carbon::parse($end));

            return $days > 0 ? $days.' days from joining date' : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param Builder<HrmsEmployee> $employeeQuery */
    public static function constrainEmploymentEndOnOrAfter(Builder $employeeQuery, string $fromDateYmd): Builder
    {
        return $employeeQuery->where(function (Builder $query) use ($fromDateYmd): void {
            $query->whereHas('regularDetail', fn (Builder $q) => $q->where(fn (Builder $d) => $d->whereNull('dateOfRetirement')->orWhereDate('dateOfRetirement', '>=', $fromDateYmd)))
                ->orWhereHas('deputationIn', fn (Builder $q) => $q->where(fn (Builder $d) => $d->whereNull('deputationCompletionDate')->whereNull('dateOfRetirement')->orWhereDate('deputationCompletionDate', '>=', $fromDateYmd)->orWhereDate('dateOfRetirement', '>=', $fromDateYmd)))
                ->orWhereHas('contractSpps', fn (Builder $q) => $q->where(fn (Builder $d) => $d->whereNull('contractInitialExpiryDate')->orWhereDate('contractInitialExpiryDate', '>=', $fromDateYmd)))
                ->orWhereHas('contractPsdp', fn (Builder $q) => $q->where(fn (Builder $d) => $d->whereNull('contractInitialExpiryDate')->orWhereDate('contractInitialExpiryDate', '>=', $fromDateYmd)))
                ->orWhereHas('resourcePersonDetail', fn (Builder $q) => $q->where(fn (Builder $d) => $d->whereNull('expiryDate')->orWhereDate('expiryDate', '>=', $fromDateYmd)))
                ->orWhereHas('shortTermDetail', fn (Builder $q) => $q->where(fn (Builder $d) => $d->whereNull('expiryDate')->orWhereDate('expiryDate', '>=', $fromDateYmd)))
                // No type-detail row yet: treat as open-ended (still employed).
                ->orWhere(function (Builder $missing): void {
                    $missing->whereDoesntHave('regularDetail')
                        ->whereDoesntHave('deputationIn')
                        ->whereDoesntHave('contractSpps')
                        ->whereDoesntHave('contractPsdp')
                        ->whereDoesntHave('resourcePersonDetail')
                        ->whereDoesntHave('shortTermDetail');
                });
        });
    }

    /** @param Builder<HrmsEmployee> $employeeQuery */
    public static function constrainDeputationCompletionBetween(Builder $employeeQuery, string $fromDateYmd, string $toDateYmd): Builder
    {
        return $employeeQuery->whereHas('deputationIn', fn (Builder $query) => $query
            ->whereNotNull('deputationCompletionDate')
            ->whereDate('deputationCompletionDate', '>=', $fromDateYmd)
            ->whereDate('deputationCompletionDate', '<=', $toDateYmd));
    }

    /** @param Builder<HrmsEmployee> $employeeQuery */
    public static function constrainProjectId(Builder $employeeQuery, int $projectId): Builder
    {
        return $employeeQuery->where(function (Builder $query) use ($projectId): void {
            $query->whereHas('contractPsdp', fn (Builder $q) => $q->where('projectId', $projectId))
                ->orWhereHas('contractSpps', fn (Builder $q) => $q->where('projectId', $projectId))
                ->orWhereHas('shortTermDetail', fn (Builder $q) => $q->where('projectId', $projectId));
        });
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
            'initialDeputationPeriodMonths' => $row?->initialDeputationPeriodMonths,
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

    private static function code(HrmsEmployee $employee): ?string
    {
        return HrmsEmployeeTypeCatalog::canonicalizeCode(
            HrmsEmployeeTypeCatalog::codeForTypeId($employee->employeeTypeId),
        );
    }

    private static function regular(HrmsEmployee $employee): mixed
    {
        $employee->loadMissing('regularDetail');

        return $employee->regularDetail;
    }

    private static function deputation(HrmsEmployee $employee): mixed
    {
        $employee->loadMissing('deputationIn');

        return $employee->deputationIn;
    }

    private static function contractSpps(HrmsEmployee $employee): mixed
    {
        $employee->loadMissing('contractSpps');

        return $employee->contractSpps;
    }

    private static function contractPsdp(HrmsEmployee $employee): mixed
    {
        $employee->loadMissing('contractPsdp');

        return $employee->contractPsdp;
    }

    private static function resourcePerson(HrmsEmployee $employee): mixed
    {
        $employee->loadMissing('resourcePersonDetail');

        return $employee->resourcePersonDetail;
    }

    private static function shortTerm(HrmsEmployee $employee): mixed
    {
        $employee->loadMissing('shortTermDetail');

        return $employee->shortTermDetail;
    }

    private static function legacy(HrmsEmployee $employee, string $key): ?string
    {
        $attributes = $employee->getAttributes();

        return array_key_exists($key, $attributes) && filled($attributes[$key])
            ? self::dateString($attributes[$key])
            : null;
    }

    private static function legacyInt(HrmsEmployee $employee, string $key): ?int
    {
        $attributes = $employee->getAttributes();

        return array_key_exists($key, $attributes) && filled($attributes[$key])
            ? (int) $attributes[$key]
            : null;
    }
}
