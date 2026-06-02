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
        if ($employee->employeeCode === null || $employee->employeeCode === '') {
            $employee->employeeCode = HrmsEmployeeCodeGenerator::next();
        }

        $employee->isActive = true;
    }

    public function saving(HrmsEmployee $employee): void
    {
        if ($employee->designationId && $employee->departmentId) {
            $valid = \App\Models\HrmsDesignation::query()
                ->where('id', $employee->designationId)
                ->where('departmentId', $employee->departmentId)
                ->exists();
            if (! $valid) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'designationId' => __('The selected designation does not belong to the selected department.'),
                ]);
            }
        }

        if ($employee->managerId && (int) $employee->managerId === (int) $employee->getKey()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'managerId' => __('An employee cannot be their own manager.'),
            ]);
        }
    }

    public function saved(HrmsEmployee $employee): void
    {
        if (! $employee->userId) {
            return;
        }

        if (! $employee->wasChanged('status') && ! $employee->wasChanged('isActive')) {
            return;
        }

        $shouldDisable = ! $employee->isActive || ! in_array((string) $employee->status, ['active'], true);

        User::query()->where('loginId', $employee->userId)->update([
            'status' => $shouldDisable ? 0 : 1,
        ]);
    }

    public function created(HrmsEmployee $employee): void
    {
        try {
            app(\App\Services\Hrms\HrmsLeaveBalanceService::class)
                ->ensureBalancesForEmployeeYear((int) $employee->getKey(), (int) now()->year);
        } catch (\Throwable) {
            // Leave tables may not exist yet during early migrations.
        }
    }
}
