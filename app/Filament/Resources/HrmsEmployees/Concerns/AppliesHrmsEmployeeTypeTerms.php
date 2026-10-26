<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployeeType;
use App\Support\HrmsEmployeeTypeTerms;
use Carbon\Carbon;

trait AppliesHrmsEmployeeTypeTerms
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function applyEmployeeTypeTerms(array $data): array
    {
        $typeId = $data['employeeTypeId'] ?? null;
        if (! filled($typeId)) {
            return $data;
        }

        $type = HrmsEmployeeType::query()->find((int) $typeId);
        if (! $type instanceof HrmsEmployeeType) {
            return $data;
        }

        $terms = HrmsEmployeeTypeTerms::resolve(
            $type,
            $data['dateOfBirth'] ?? null,
            $data['joiningDate'] ?? null,
        );

        if (filled($terms['duration'])) {
            $data['duration'] = $terms['duration'];
        }

        $isRegular = HrmsEmployeeForm::isRegularEmploymentType($typeId);
        $isDeputation = HrmsEmployeeForm::isDeputationEmploymentType($typeId);

        if ($isRegular || $isDeputation) {
            $enteredRetirement = $this->normalizeTermExpiryDate($data['dateOfRetirement'] ?? null);
            if ($enteredRetirement !== null) {
                $data['dateOfRetirement'] = $enteredRetirement;
            } else {
                $ageYears = $isRegular
                    ? (int) ($type->retirementAgeYears ?: HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS)
                    : HrmsEmployeeTypeTerms::SERVICE_RETIREMENT_AGE_YEARS;
                $data['dateOfRetirement'] = HrmsEmployeeTypeTerms::serviceRetirementDate(
                    $data['dateOfBirth'] ?? null,
                    $ageYears,
                );
            }
            $remaining = HrmsEmployeeTypeTerms::remainingUntilLabel($data['dateOfRetirement'] ?? null);
            if (filled($remaining)) {
                $data['duration'] = $remaining;
            }

            if ($isDeputation && ! filled($data['deputationCompletionDate'] ?? null)) {
                $joining = $this->parseTermDate($data['joiningDate'] ?? null);
                $months = filled($data['initialDeputationPeriodMonths'] ?? null)
                    ? (int) $data['initialDeputationPeriodMonths']
                    : 0;
                if ($joining && $months > 0) {
                    $data['deputationCompletionDate'] = $joining->copy()->addMonths($months)->toDateString();
                }
            }

            return $data;
        }

        $data['dateOfRetirement'] = $terms['dateOfRetirement'];

        // Contract: form months / computed expiry ? current end on dateOfRetirement.
        if (HrmsEmployeeForm::isContractEmploymentType($typeId)) {
            $expiry = $this->normalizeTermExpiryDate($data['contractInitialExpiryDate'] ?? null);
            if ($expiry === null && filled($data['joiningDate'] ?? null) && filled($data['initialContractPeriodMonths'] ?? null)) {
                try {
                    $months = (int) $data['initialContractPeriodMonths'];
                    if ($months > 0) {
                        $expiry = Carbon::parse((string) $data['joiningDate'])->startOfDay()
                            ->addMonths($months)
                            ->toDateString();
                    }
                } catch (\Throwable) {
                    $expiry = null;
                }
            }
            if ($expiry !== null) {
                $data['dateOfRetirement'] = $expiry;
            }
        }

        // Resource Person / Short Term: prefer explicit term expiry / days.
        if (
            HrmsEmployeeForm::isResourcePersonEmploymentType($typeId)
            || HrmsEmployeeForm::isShortTermEmploymentType($typeId)
        ) {
            $expiry = $this->normalizeTermExpiryDate($data['resourcePersonExpiryDate'] ?? null);
            if ($expiry !== null) {
                $data['dateOfRetirement'] = $expiry;
            } elseif (filled($data['resourcePersonTermDays'] ?? null) && filled($data['joiningDate'] ?? null)) {
                try {
                    $joining = Carbon::parse((string) $data['joiningDate'])->startOfDay();
                    $days = (int) $data['resourcePersonTermDays'];
                    if ($days > 0) {
                        $data['dateOfRetirement'] = $joining->copy()->addDays($days)->toDateString();
                        $data['duration'] = $days.' days from joining date';
                    }
                } catch (\Throwable) {
                    // Keep type-based terms.
                }
            }
        }

        return $data;
    }

    private function normalizeTermExpiryDate(mixed $value): ?string
    {
        $parsed = $this->parseTermDate($value);

        return $parsed?->toDateString();
    }

    private function parseTermDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        $value = trim((string) $value);

        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
            }

            return Carbon::createFromFormat('d-m-Y', $value)->startOfDay();
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
