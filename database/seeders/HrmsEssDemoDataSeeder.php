<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Models\HrmsLeaveRequest;
use App\Models\HrmsLeaveType;
use App\Models\HrmsTrainingEnrollment;
use App\Support\HrmsEss;
use App\Models\HrmsTrainingProgram;
use App\Models\HrmsTrainingSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Wireframe-style ESS sample data for emp.driver (Dashboard, Leave, Attendance, Training).
 * Safe to re-run: removes rows tagged with REASON_MARKER / attendance note marker.
 */
class HrmsEssDemoDataSeeder extends Seeder
{
    private const REASON_MARKER = '[HRMS_SEED_ESS]';

    private const ATTENDANCE_NOTE = 'ESS demo attendance';

    private const DEMO_USERNAME = 'emp.driver';

    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $employee = $this->resolveDemoEmployee();
        if (! $employee) {
            $this->command?->warn('HrmsEssDemoDataSeeder: run HrmsEmployeeDemoLoginSeeder first ('.self::DEMO_USERNAME.' missing).');

            return;
        }

        $employeeId = (int) $employee->id;

        HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->where('reason', 'like', '%'.self::REASON_MARKER.'%')
            ->delete();

        HrmsAttendance::query()
            ->where('employeeId', $employeeId)
            ->where('checkInNote', self::ATTENDANCE_NOTE)
            ->delete();

        $this->seedApprovedLeave($employeeId);
        $this->seedAttendance($employeeId);
        $this->seedTraining($employeeId);

        $this->command?->info('HrmsEssDemoDataSeeder: ESS demo data for employee #'.$employeeId.' ('.self::DEMO_USERNAME.').');
    }

    private function resolveDemoEmployee(): ?HrmsEmployee
    {
        $loginId = User::query()->where('username', self::DEMO_USERNAME)->value('loginId');
        if ($loginId) {
            $byUser = HrmsEmployee::query()
                ->where('userId', $loginId)
                ->where('isActive', true)
                ->first();
            if ($byUser) {
                return $byUser;
            }
        }

        return HrmsEmployee::query()
            ->where('employeeCode', 'DEMO-E13')
            ->where('isActive', true)
            ->first();
    }

    private function seedApprovedLeave(int $employeeId): void
    {
        $lfpId = (int) (HrmsLeaveType::query()->where('code', 'lfp')->value('id') ?? 0);
        $rrId = (int) (HrmsLeaveType::query()->where('code', 'rr_leave')->value('id') ?? 0);
        $exPkId = (int) (HrmsLeaveType::query()->where('code', 'ex_pakistan')->value('id') ?? 0);

        $rows = [
            [$lfpId, '2026-05-18', '2026-05-18', 1, 'medical', null, null, 'Medical leave — fever'],
            [$rrId, '2026-06-02', '2026-06-06', 5, null, null, null, 'Rest & recreation — planned break'],
            [$lfpId, '2026-05-07', '2026-05-07', 1, 'other', 'Family matter', null, 'LFP other (demo)'],
            [$exPkId, '2026-05-10', '2026-05-11', 2, null, null, 'Training abroad', 'Ex-Pakistan leave — follow-up'],
        ];

        foreach ($rows as [$leaveTypeId, $start, $end, $days, $lfpSub, $lfpOther, $exPurpose, $reason]) {
            $leaveTypeId = (int) $leaveTypeId;
            if ($leaveTypeId < 1) {
                continue;
            }

            HrmsLeaveRequest::query()->create([
                'employeeId' => $employeeId,
                'leaveTypeId' => $leaveTypeId,
                'lfpSubType' => $lfpSub,
                'lfpOtherDetail' => $lfpOther,
                'exPakistanPurpose' => $exPurpose,
                'startDate' => $start,
                'endDate' => $end,
                'totalDays' => $days,
                'reason' => $reason.' '.self::REASON_MARKER,
                'status' => 'approved',
                'approvedAt' => now()->subDays(3),
                'recordedByName' => 'HR Admin (demo)',
                'entrySource' => 'hr',
            ]);
        }
    }

    private function seedAttendance(int $employeeId): void
    {
        $end = now()->toDateString();
        $start = now()->subDays(29)->toDateString();
        $cursor = Carbon::parse($start);

        while ($cursor->toDateString() <= $end) {
            if ($cursor->isWeekend()) {
                $cursor->addDay();

                continue;
            }

            $date = $cursor->toDateString();
            $dayOfMonth = (int) $cursor->format('j');
            $status = match (true) {
                $dayOfMonth % 11 === 0 => 'absent',
                $dayOfMonth % 7 === 0 => 'late',
                default => 'present',
            };

            $checkIn = $status === 'late' ? '09:25:00' : '09:00:00';
            $checkOut = '17:00:00';

            HrmsAttendance::query()->create([
                'employeeId' => $employeeId,
                'attendanceDate' => $date,
                'checkInTime' => $checkIn,
                'checkOutTime' => $checkOut,
                'totalHours' => $status === 'absent' ? 0 : 8,
                'status' => $status,
                'checkInNote' => self::ATTENDANCE_NOTE,
            ]);

            $cursor->addDay();
        }
    }

    private function seedTraining(int $employeeId): void
    {
        if (! Schema::hasTable('hrms_training_programs')) {
            return;
        }

        HrmsEss::syncWireframeTrainingCatalogue();

        $programIds = HrmsTrainingProgram::query()
            ->whereIn('title', array_column(HrmsEss::wireframeCataloguePrograms(), 'title'))
            ->pluck('id', 'title')
            ->all();

        $safetyId = $programIds['Occupational Safety'] ?? null;
        $recordsId = $programIds['Records management & filing'] ?? null;

        if ($safetyId) {
            HrmsTrainingSession::query()->firstOrCreate(
                [
                    'trainingId' => $safetyId,
                    'sessionDate' => '2026-05-22',
                ],
                [
                    'startTime' => '09:00:00',
                    'endTime' => '17:00:00',
                    'location' => 'Training Room A',
                    'status' => 'scheduled',
                ],
            );
        }

        HrmsTrainingEnrollment::query()
            ->where('employeeId', $employeeId)
            ->whereIn('trainingId', array_values($programIds))
            ->delete();

        if ($safetyId) {
            HrmsTrainingEnrollment::query()->create([
                'trainingId' => $safetyId,
                'employeeId' => $employeeId,
                'status' => 'in_progress',
                'createdAt' => Carbon::parse('2026-04-15'),
            ]);
        }

        if ($recordsId) {
            HrmsTrainingEnrollment::query()->create([
                'trainingId' => $recordsId,
                'employeeId' => $employeeId,
                'status' => 'assigned',
                'createdAt' => Carbon::parse('2026-05-01'),
            ]);
        }
    }
}
