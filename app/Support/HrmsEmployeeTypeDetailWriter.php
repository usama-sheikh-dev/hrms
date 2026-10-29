<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeContractPsdp;
use App\Models\HrmsEmployeeContractSpps;
use App\Models\HrmsEmployeeDeputationIn;
use App\Models\HrmsEmployeeRegular;
use App\Models\HrmsEmployeeResourcePerson;
use App\Models\HrmsEmployeeShortTerm;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

final class HrmsEmployeeTypeDetailWriter
{
    /**
     * @param  array<string, mixed>  $form Raw Livewire form data, before virtual fields are stripped.
     */
    public function syncFromEmployeeForm(HrmsEmployee $employee, array $form): void
    {
        $detailKey = $this->detailKeyForEmployee($employee);
        $this->deleteOtherDetails((int) $employee->getKey(), $detailKey);

        if ($detailKey === null) {
            return;
        }

        [$model, $attributes] = match ($detailKey) {
            'regular' => [HrmsEmployeeRegular::class, [
                'governmentServiceEntryDate' => $this->date($this->value($employee, $form, 'governmentServiceEntryDate')),
                'quotaId' => $this->value($employee, $form, 'quotaId'),
                'dateOfRetirement' => $this->date($this->value($employee, $form, 'dateOfRetirement')),
                'previousDepartmentName' => $this->value($employee, $form, 'previousDepartmentName'),
                'previousDesignationWithBps' => $this->value($employee, $form, 'previousDesignationWithBps'),
            ]],
            'deputation_in' => [HrmsEmployeeDeputationIn::class, [
                'parentOffice' => $this->value($employee, $form, 'previousDepartmentName'),
                'parentOfficeDesignation' => $this->value($employee, $form, 'previousDesignationWithBps'),
                'parentOfficePayScale' => $form['parentOfficePayScale'] ?? null,
                'occupationalGroupCtp' => $form['occupationalGroupCtp'] ?? null,
                'governmentServiceEntryDate' => $this->date($this->value($employee, $form, 'governmentServiceEntryDate')),
                'dateOfRetirement' => $this->date($this->value($employee, $form, 'dateOfRetirement')),
                'initialDeputationPeriodMonths' => $form['initialDeputationPeriodMonths']
                    ?? $form['initialDeputationPeriodYears']
                    ?? $employee->initialDeputationPeriodMonths,
                'deputationCompletionDate' => $this->date($form['deputationCompletionDate'] ?? $employee->deputationCompletionDate),
                'payScaleInNavttc' => filled($form['payScaleGrade'] ?? null)
                    ? $form['payScaleGrade']
                    : $employee->resolvedPayScaleGrade(),
                'firstTimePostingInNavttc' => $form['firstTimePostingInNavttc'] ?? $employee->firstTimePostingInNavttc,
                'deputationTermNumber' => $form['deputationTermNumber'] ?? $employee->deputationTermNumber,
                'deputationFileNo' => $form['deputationFileNo'] ?? $employee->deputationFileNo,
                // Extension fields are managed by the Extension action/module — preserve existing.
                'extensionFurtherPeriodYears' => array_key_exists('deputationExtensionYears', $form)
                    ? ($form['deputationExtensionYears'] ?? null)
                    : $employee->deputationIn?->extensionFurtherPeriodYears,
                'extendedWithEffectFrom' => array_key_exists('deputationExtendedFrom', $form)
                    ? $this->date($form['deputationExtendedFrom'] ?? null)
                    : $employee->deputationIn?->extendedWithEffectFrom,
                'dateOfExpiryOfDeputation' => array_key_exists('deputationExpiryDate', $form)
                    ? $this->date($form['deputationExpiryDate'] ?? null)
                    : $employee->deputationIn?->dateOfExpiryOfDeputation,
            ]],
            'contract_spps' => [HrmsEmployeeContractSpps::class, [
                'projectId' => $this->value($employee, $form, 'projectId'),
                'initialContractPeriodMonths' => $this->contractPeriodMonths($employee, $form),
                'contractInitialExpiryDate' => $this->date($form['contractInitialExpiryDate'] ?? $employee->dateOfRetirement),
            ]],
            'contract_psdp' => [HrmsEmployeeContractPsdp::class, [
                'projectId' => $this->value($employee, $form, 'projectId'),
                'initialContractPeriodMonths' => $this->contractPeriodMonths($employee, $form),
                'contractInitialExpiryDate' => $this->date($form['contractInitialExpiryDate'] ?? $employee->dateOfRetirement),
            ]],
            'resource_person' => [HrmsEmployeeResourcePerson::class, [
                'termDays' => $form['resourcePersonTermDays'] ?? 89,
                'expiryDate' => $this->date($form['resourcePersonExpiryDate'] ?? $employee->dateOfRetirement),
            ]],
            'short_term' => [HrmsEmployeeShortTerm::class, [
                'projectId' => $this->value($employee, $form, 'projectId'),
                'termDays' => $form['resourcePersonTermDays'] ?? 89,
                'expiryDate' => $this->date($form['resourcePersonExpiryDate'] ?? $employee->dateOfRetirement),
            ]],
        };

        /** @var class-string<Model> $model */
        $model::query()->updateOrCreate(['employeeId' => $employee->getKey()], $attributes);
    }

    public function detailKeyForEmployee(HrmsEmployee $employee): ?string
    {
        $code = HrmsEmployeeTypeCatalog::canonicalizeCode(
            HrmsEmployeeTypeCatalog::codeForTypeId($employee->employeeTypeId),
        );

        return match ($code) {
            HrmsEmployeeTypeCatalog::CODE_REGULAR => 'regular',
            HrmsEmployeeTypeCatalog::CODE_DEPUTATION => 'deputation_in',
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_SPPS => 'contract_spps',
            HrmsEmployeeTypeCatalog::CODE_CONTRACT_PSDP => 'contract_psdp',
            HrmsEmployeeTypeCatalog::CODE_RESOURCE_PERSON => 'resource_person',
            HrmsEmployeeTypeCatalog::CODE_SHORT_TERM => 'short_term',
            default => null,
        };
    }

    /**
     * @return array<string, class-string<Model>>
     */
    private function detailModels(): array
    {
        return [
            'regular' => HrmsEmployeeRegular::class,
            'deputation_in' => HrmsEmployeeDeputationIn::class,
            'contract_spps' => HrmsEmployeeContractSpps::class,
            'contract_psdp' => HrmsEmployeeContractPsdp::class,
            'resource_person' => HrmsEmployeeResourcePerson::class,
            'short_term' => HrmsEmployeeShortTerm::class,
        ];
    }

    private function deleteOtherDetails(int $employeeId, ?string $keep): void
    {
        foreach ($this->detailModels() as $key => $model) {
            if ($key !== $keep) {
                $model::query()->where('employeeId', $employeeId)->delete();
            }
        }
    }

    /**
     * Form values are authoritative when supplied; otherwise retain the persisted employee snapshot.
     *
     * @param  array<string, mixed>  $form
     */
    private function value(HrmsEmployee $employee, array $form, string $key): mixed
    {
        return array_key_exists($key, $form) ? $form[$key] : $employee->getAttribute($key);
    }

    private function date(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return HrmsEmployeeForm::toStorageDate($value);
    }

    /**
     * @param  array<string, mixed>  $form
     */
    private function contractPeriodMonths(HrmsEmployee $employee, array $form): ?int
    {
        if (filled($form['initialContractPeriodMonths'] ?? null)) {
            return (int) $form['initialContractPeriodMonths'];
        }

        if (! filled($employee->joiningDate) || ! filled($employee->dateOfRetirement)) {
            return null;
        }

        try {
            return (int) $employee->joiningDate->diffInMonths($employee->dateOfRetirement);
        } catch (\Throwable) {
            return null;
        }
    }
}
