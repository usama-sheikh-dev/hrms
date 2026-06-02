<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployee;
use App\Models\HrmsLeaveBalance;
use App\Models\HrmsLeaveType;

final class HrmsLeaveBalanceService
{
    /**
     * Create missing balance rows for an employee for the given calendar year
     * (one per active leave type, totalDays copied from leave type maxDays).
     */
    public function ensureBalancesForEmployeeYear(int $employeeId, int $year): void
    {
        $types = HrmsLeaveType::query()->where('status', 'active')->orderBy('id')->get(['id', 'maxDays']);

        foreach ($types as $type) {
            HrmsLeaveBalance::query()->firstOrCreate(
                [
                    'employeeId' => $employeeId,
                    'leaveTypeId' => $type->id,
                    'year' => $year,
                ],
                [
                    'totalDays' => (int) $type->maxDays,
                    'usedDays' => 0,
                ]
            );
        }
    }

    /**
     * Ensure every current HRMS employee (active + isActive) has balance rows for the year.
     */
    public function ensureBalancesForAllEmployeesYear(int $year): void
    {
        $ids = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->pluck('id');

        foreach ($ids as $employeeId) {
            $this->ensureBalancesForEmployeeYear((int) $employeeId, $year);
        }
    }

    public function assertEnoughRemaining(int $employeeId, int $leaveTypeId, int $year, int $requestedDays): void
    {
        /** @var HrmsLeaveBalance|null $row */
        $row = HrmsLeaveBalance::query()
            ->where('employeeId', $employeeId)
            ->where('leaveTypeId', $leaveTypeId)
            ->where('year', $year)
            ->first();

        if (! $row) {
            throw new \InvalidArgumentException('No leave balance is set up for this employee and leave type for '.$year.'.');
        }

        $remaining = (int) ($row->remainingDays ?? max(0, (int) $row->totalDays - (int) $row->usedDays));
        if ($remaining < $requestedDays) {
            throw new \InvalidArgumentException('Insufficient leave balance: '.$remaining.' day(s) remaining, '.$requestedDays.' requested.');
        }
    }

    /**
     * Lock row and increment used days (approve path).
     */
    public function deductForApproval(int $employeeId, int $leaveTypeId, int $year, int $days): void
    {
        /** @var HrmsLeaveBalance $row */
        $row = HrmsLeaveBalance::query()
            ->where('employeeId', $employeeId)
            ->where('leaveTypeId', $leaveTypeId)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();

        $remaining = (int) $row->totalDays - (int) $row->usedDays;
        if ($remaining < $days) {
            throw new \InvalidArgumentException('Insufficient leave balance: '.$remaining.' day(s) remaining, '.$days.' requested.');
        }

        $row->usedDays = (int) $row->usedDays + $days;
        $row->save();
    }
}
