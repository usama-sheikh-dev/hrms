<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\HrmsEmployee;
use App\Models\User;
use App\Services\HrmsEmployeeCodeGenerator;

class HrmsEmployeeObserver
{
    public function creating(HrmsEmployee $employee): void
    {
        if ($employee->employee_code === null || $employee->employee_code === '') {
            $employee->employee_code = HrmsEmployeeCodeGenerator::next();
        }

        $employee->is_active = true;
    }

    public function saving(HrmsEmployee $employee): void
    {
        if ($employee->designation_id && $employee->department_id) {
            $valid = \App\Models\HrmsDesignation::query()
                ->where('id', $employee->designation_id)
                ->where('department_id', $employee->department_id)
                ->exists();
            if (! $valid) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'designation_id' => __('The selected designation does not belong to the selected department.'),
                ]);
            }
        }

        if ($employee->manager_id && (int) $employee->manager_id === (int) $employee->getKey()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'manager_id' => __('An employee cannot be their own manager.'),
            ]);
        }
    }

    public function saved(HrmsEmployee $employee): void
    {
        if (! $employee->user_id) {
            return;
        }

        if (! $employee->wasChanged('status') && ! $employee->wasChanged('is_active')) {
            return;
        }

        $shouldDisable = ! $employee->is_active || ! in_array((string) $employee->status, ['active'], true);

        User::query()->where('loginId', $employee->user_id)->update([
            'status' => $shouldDisable ? 0 : 1,
        ]);
    }
}
