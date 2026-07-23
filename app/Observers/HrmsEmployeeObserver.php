<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\HrmsEmployee;
use App\Models\User;
use App\Services\HrmsEmployeeCodeGenerator;
use App\Services\HrmsEmployeeFileNumber;
use App\Support\HrmsDesignationPlacement;

class HrmsEmployeeObserver
{
    public function creating(HrmsEmployee $employee): void
    {
        if ($employee->employeeCode === null || $employee->employeeCode === '') {
            $employee->employeeCode = HrmsEmployeeCodeGenerator::next();
        }

        if ($employee->empNumber === null || $employee->empNumber === '') {
            $employee->empNumber = HrmsEmployeeFileNumber::next();
        }

        $employee->isActive = true;
    }

    public function saving(HrmsEmployee $employee): void
    {
        if ($employee->designationId) {
            $designation = \App\Models\HrmsDesignation::query()->find($employee->designationId);
            if ($designation && ! HrmsDesignationPlacement::matchesEmployeePlacement(
                $designation,
                [
                    'orgHeadId' => $employee->orgHeadId,
                    'orgWingId' => $employee->orgWingId,
                    'orgSectionId' => $employee->orgSectionId,
                    'orgSubSection1Id' => $employee->orgSubSection1Id,
                    'orgSubSection2Id' => $employee->orgSubSection2Id,
                ],
                $employee->roleLevelCode,
            )) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'designationId' => __('The selected designation does not match the employee organogram placement.'),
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
