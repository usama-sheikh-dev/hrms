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

        $data['dateOfRetirement'] = $terms['dateOfRetirement'];

        // Contract: form months / computed expiry → current end on dateOfRetirement.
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

        // Deputation: completion date is the current employment end snapshot.
        if (HrmsEmployeeForm::isDeputationEmploymentType($typeId)) {
            $completion = $this->normalizeTermExpiryDate($data['deputationCompletionDate'] ?? null);
            if ($completion !== null) {
                $data['dateOfRetirement'] = $completion;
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
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->toDateString();
        }

        $value = trim((string) $value);

        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return Carbon::createFromFormat('Y-m-d', $value)->toDateString();
            }

            return Carbon::createFromFormat('d-m-Y', $value)->toDateString();
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
