<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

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

        // Resource Person / Short Term: prefer explicit 89-day (or selected) term expiry.
        if (filled($data['resourcePersonExpiryDate'] ?? null)) {
            $expiry = $this->normalizeTermExpiryDate($data['resourcePersonExpiryDate']);
            if ($expiry !== null) {
                $data['dateOfRetirement'] = $expiry;
            }
        } elseif (filled($data['resourcePersonTermDays'] ?? null) && filled($data['joiningDate'] ?? null)) {
            try {
                $joining = Carbon::parse((string) $data['joiningDate'])->startOfDay();
                $days = (int) $data['resourcePersonTermDays'];
                if ($days > 0) {
                    $data['dateOfRetirement'] = $joining->copy()->addDays($days)->toDateString();
                    $data['resourcePersonExpiryDate'] = $data['dateOfRetirement'];
                    $data['duration'] = $days.' days from joining date';
                }
            } catch (\Throwable) {
                // Keep type-based terms.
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
