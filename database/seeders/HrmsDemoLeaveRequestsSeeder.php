<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsLeaveRequest;
use App\Models\HrmsLeaveType;
use Illuminate\Database\Seeder;

/**
 * Inserts pending leave requests dated "today" so HR can see rows in the leave table.
 * Safe to re-run: removes previous rows created by this seeder (reason marker).
 */
class HrmsDemoLeaveRequestsSeeder extends Seeder
{
    private const REASON_MARKER = '[HRMS_SEED_LEAVE]';

    public function run(): void
    {
        HrmsLeaveRequest::query()
            ->where('reason', 'like', '%'.self::REASON_MARKER.'%')
            ->delete();

        $leaveTypeIds = HrmsLeaveType::query()
            ->where('status', 'active')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($leaveTypeIds === []) {
            $this->command?->warn('HrmsDemoLeaveRequestsSeeder: no active leave types; run HrmsLeaveTypesSeeder first.');

            return;
        }

        $today = now()->toDateString();

        $employees = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->orderBy('id')
            ->limit(12)
            ->pluck('id')
            ->all();

        if ($employees === []) {
            $this->command?->warn('HrmsDemoLeaveRequestsSeeder: no active employees in hrms_employees.');

            return;
        }

        $i = 0;
        foreach ($employees as $employeeId) {
            $leaveTypeId = (int) $leaveTypeIds[$i % count($leaveTypeIds)];
            $i++;

            HrmsLeaveRequest::query()->create([
                'employeeId' => $employeeId,
                'leaveTypeId' => $leaveTypeId,
                'startDate' => $today,
                'endDate' => $today,
                'totalDays' => 1,
                'reason' => 'Sample leave for today '.self::REASON_MARKER,
                'status' => 'pending',
                'approvedBy' => null,
                'approvalNote' => null,
                'approvedAt' => null,
            ]);
        }

        $this->command?->info('HrmsDemoLeaveRequestsSeeder: created '.count($employees).' pending request(s) for '.$today.'.');
    }
}
