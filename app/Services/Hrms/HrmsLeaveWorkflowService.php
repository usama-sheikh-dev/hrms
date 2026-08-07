<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsLeaveRequest;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsLeaveNature;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class HrmsLeaveWorkflowService
{
    public function __construct(
        private readonly HrmsLeaveBalanceService $balances,
        private readonly HrmsAttendanceService $attendance,
    ) {}

    /**
     * @param  array<string, mixed>  $data  employeeId, leaveTypeId, startDate, endDate (Y-m-d or d-m-Y), reason
     */
    public function submitRequest(array $data, int $actorLoginId): HrmsLeaveRequest
    {
        $employeeId = (int) ($data['employeeId'] ?? 0);
        $leaveTypeId = (int) ($data['leaveTypeId'] ?? 0);
        $reason = isset($data['reason']) ? trim((string) $data['reason']) : null;

        $start = $this->parseDate($data['startDate'] ?? '');
        $end = $this->parseDate($data['endDate'] ?? '');

        if ($leaveTypeId < 1) {
            throw new InvalidArgumentException('Select a leave type.');
        }

        HrmsLeaveNature::assertNatureFields($data);

        HrmsLeaveAccess::assertEmployeeMaySubmitLeaveFor(auth()->user(), $employeeId);

        if ($end->lt($start)) {
            throw new InvalidArgumentException('End date must be on or after the start date.');
        }

        $totalDays = $this->inclusiveCalendarDays($start, $end);
        $year = (int) $start->format('Y');

        $nature = HrmsLeaveNature::normalizedNatureAttributes($data);

        return DB::transaction(function () use ($employeeId, $leaveTypeId, $start, $end, $totalDays, $year, $reason, $nature): HrmsLeaveRequest {
            $this->assertNoOverlap($employeeId, $start, $end, null);

            $this->balances->ensureBalancesForEmployeeYear($employeeId, $year);
            $this->balances->assertEnoughRemaining($employeeId, $leaveTypeId, $year, $totalDays);

            $req = new HrmsLeaveRequest;
            $req->employeeId = $employeeId;
            $req->leaveTypeId = $leaveTypeId;
            $req->lfpSubType = $nature['lfpSubType'];
            $req->lfpOtherDetail = $nature['lfpOtherDetail'];
            $req->exPakistanPurpose = $nature['exPakistanPurpose'];
            $req->startDate = $start->format('Y-m-d');
            $req->endDate = $end->format('Y-m-d');
            $req->totalDays = $totalDays;
            $req->reason = $reason;
            $req->status = 'pending';
            $req->approvedBy = null;
            $req->approvalNote = null;
            $req->approvedAt = null;
            $req->save();

            return $req->fresh(['employee', 'leaveType']);
        });
    }

    /**
     * HR records leave directly (wireframe): approved immediately, balance deducted, attendance updated.
     *
     * @param  array<string, mixed>  $data  employeeId, leaveTypeId, startDate, endDate, reason, attachmentFileName?, recordedByName?
     */
    public function recordManualLeave(array $data, int $actorLoginId): HrmsLeaveRequest
    {
        $employeeId = (int) ($data['employeeId'] ?? 0);
        $leaveTypeId = (int) ($data['leaveTypeId'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($reason === '') {
            throw new InvalidArgumentException('Reason / details are required.');
        }

        if (! HrmsLeaveAccess::maySubmitLeaveOnBehalfOfOthers(auth()->user())) {
            throw new InvalidArgumentException('You are not allowed to record leave for other employees.');
        }

        HrmsLeaveAccess::assertEmployeeMaySubmitLeaveFor(auth()->user(), $employeeId);

        $start = $this->parseDate($data['startDate'] ?? '');
        $end = $this->parseDate($data['endDate'] ?? '');

        if ($leaveTypeId < 1 || $employeeId < 1) {
            throw new InvalidArgumentException('Select an employee and leave type.');
        }

        HrmsLeaveNature::assertNatureFields($data);

        if ($end->lt($start)) {
            throw new InvalidArgumentException('End date must be on or after the start date.');
        }

        $totalDays = $this->inclusiveCalendarDays($start, $end);
        $year = (int) $start->format('Y');
        $attachment = isset($data['attachmentFileName']) ? trim((string) $data['attachmentFileName']) : null;
        $recordedByRaw = isset($data['recordedByName']) ? trim((string) $data['recordedByName']) : null;
        $recordedBy = $recordedByRaw !== null && $recordedByRaw !== ''
            ? (HrmsLeaveRequest::formatDisplayRecordedByName($recordedByRaw) ?: null)
            : null;

        $nature = HrmsLeaveNature::normalizedNatureAttributes($data);

        return DB::transaction(function () use (
            $employeeId,
            $leaveTypeId,
            $start,
            $end,
            $totalDays,
            $year,
            $reason,
            $actorLoginId,
            $attachment,
            $recordedBy,
            $nature
        ): HrmsLeaveRequest {
            $this->assertNoOverlap($employeeId, $start, $end, null);

            $this->balances->ensureBalancesForEmployeeYear($employeeId, $year);
            $this->balances->assertEnoughRemaining($employeeId, $leaveTypeId, $year, $totalDays);
            $this->balances->deductForApproval($employeeId, $leaveTypeId, $year, $totalDays);

            $req = new HrmsLeaveRequest;
            $req->employeeId = $employeeId;
            $req->leaveTypeId = $leaveTypeId;
            $req->lfpSubType = $nature['lfpSubType'];
            $req->lfpOtherDetail = $nature['lfpOtherDetail'];
            $req->exPakistanPurpose = $nature['exPakistanPurpose'];
            $req->startDate = $start->format('Y-m-d');
            $req->endDate = $end->format('Y-m-d');
            $req->totalDays = $totalDays;
            $req->reason = $reason;
            $req->status = 'approved';
            $req->approvedBy = $actorLoginId;
            $req->approvalNote = null;
            $req->approvedAt = now();
            $req->attachmentFileName = $attachment !== '' ? $attachment : null;
            $req->recordedByName = $recordedBy !== '' ? $recordedBy : null;
            $req->entrySource = 'manual';
            $req->save();

            $this->attendance->markOnLeaveForDateRange(
                $employeeId,
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
                $actorLoginId
            );

            return $req->fresh(['employee', 'leaveType']);
        });
    }

    /**
     * @param  array<string, mixed>  $data  startDate, endDate, leaveTypeId, reason (employee fixed)
     */
    public function updatePendingRequest(HrmsLeaveRequest $request, array $data, int $actorLoginId): HrmsLeaveRequest
    {
        if ($request->status !== 'pending') {
            throw new InvalidArgumentException('Only pending requests can be edited.');
        }

        if (! HrmsLeaveAccess::canActOnBehalfOfEmployee(auth()->user(), (int) $request->employeeId)) {
            throw new InvalidArgumentException('You cannot edit this leave request.');
        }

        $leaveTypeId = (int) ($data['leaveTypeId'] ?? $request->leaveTypeId);
        $reason = array_key_exists('reason', $data) ? trim((string) $data['reason']) : $request->reason;

        $start = $this->parseDate($data['startDate'] ?? $request->startDate);
        $end = $this->parseDate($data['endDate'] ?? $request->endDate);

        if ($end->lt($start)) {
            throw new InvalidArgumentException('End date must be on or after the start date.');
        }

        HrmsLeaveNature::assertNatureFields(array_merge($data, ['leaveTypeId' => $leaveTypeId]));

        $totalDays = $this->inclusiveCalendarDays($start, $end);
        $year = (int) $start->format('Y');
        $nature = HrmsLeaveNature::normalizedNatureAttributes(array_merge($data, ['leaveTypeId' => $leaveTypeId]));

        return DB::transaction(function () use ($request, $leaveTypeId, $start, $end, $totalDays, $year, $reason, $nature): HrmsLeaveRequest {
            $employeeId = (int) $request->employeeId;
            $this->assertNoOverlap($employeeId, $start, $end, (int) $request->id);

            $this->balances->ensureBalancesForEmployeeYear($employeeId, $year);
            $this->balances->assertEnoughRemaining($employeeId, $leaveTypeId, $year, $totalDays);

            $request->leaveTypeId = $leaveTypeId;
            $request->lfpSubType = $nature['lfpSubType'];
            $request->lfpOtherDetail = $nature['lfpOtherDetail'];
            $request->exPakistanPurpose = $nature['exPakistanPurpose'];
            $request->startDate = $start->format('Y-m-d');
            $request->endDate = $end->format('Y-m-d');
            $request->totalDays = $totalDays;
            $request->reason = $reason;
            $request->save();

            return $request->fresh(['employee', 'leaveType']);
        });
    }

    public function approve(int $leaveRequestId, int $actorLoginId, ?string $note = null): HrmsLeaveRequest
    {
        if (! Hrms::ability(auth()->user(), 'leave.approve')) {
            throw new InvalidArgumentException('Only users with leave approval rights can approve leave.');
        }

        return DB::transaction(function () use ($leaveRequestId, $actorLoginId, $note): HrmsLeaveRequest {
            /** @var HrmsLeaveRequest $req */
            $req = HrmsLeaveRequest::query()->whereKey($leaveRequestId)->lockForUpdate()->firstOrFail();

            if ($req->status !== 'pending') {
                throw new InvalidArgumentException('Only pending requests can be approved.');
            }

            $year = (int) Carbon::parse((string) $req->startDate)->format('Y');
            $this->balances->ensureBalancesForEmployeeYear((int) $req->employeeId, $year);
            $this->balances->deductForApproval((int) $req->employeeId, (int) $req->leaveTypeId, $year, (int) $req->totalDays);

            $req->status = 'approved';
            $req->approvedBy = $actorLoginId;
            $req->approvalNote = $note !== null && $note !== '' ? $note : null;
            $req->approvedAt = now();
            $req->save();

            $this->attendance->markOnLeaveForDateRange(
                (int) $req->employeeId,
                Carbon::parse((string) $req->startDate)->format('Y-m-d'),
                Carbon::parse((string) $req->endDate)->format('Y-m-d'),
                $actorLoginId
            );

            return $req->fresh(['employee', 'leaveType']);
        });
    }

    public function reject(int $leaveRequestId, int $actorLoginId, string $note): HrmsLeaveRequest
    {
        if (! Hrms::ability(auth()->user(), 'leave.approve')) {
            throw new InvalidArgumentException('Only users with leave approval rights can reject leave.');
        }

        $note = trim($note);
        if ($note === '') {
            throw new InvalidArgumentException('A rejection note is required.');
        }

        return DB::transaction(function () use ($leaveRequestId, $actorLoginId, $note): HrmsLeaveRequest {
            /** @var HrmsLeaveRequest $req */
            $req = HrmsLeaveRequest::query()->whereKey($leaveRequestId)->lockForUpdate()->firstOrFail();

            if ($req->status !== 'pending') {
                throw new InvalidArgumentException('Only pending requests can be rejected.');
            }

            $req->status = 'rejected';
            $req->approvedBy = $actorLoginId;
            $req->approvalNote = $note;
            $req->approvedAt = now();
            $req->save();

            return $req->fresh(['employee', 'leaveType']);
        });
    }

    /**
     * Pending requests may be cancelled by the owning employee, by HR managers (same bar as approve/reject),
     * or by support/admin ({@see HrmsLeaveAccess::mayCancelAnyPendingLeave()}).
     * Optional note is stored on {@see HrmsLeaveRequest::$approvalNote} when provided.
     */
    public function cancel(int $leaveRequestId, int $actorLoginId, ?string $note = null): HrmsLeaveRequest
    {
        return DB::transaction(function () use ($leaveRequestId, $note): HrmsLeaveRequest {
            /** @var HrmsLeaveRequest $req */
            $req = HrmsLeaveRequest::query()->whereKey($leaveRequestId)->lockForUpdate()->firstOrFail();

            if ($req->status !== 'pending') {
                throw new InvalidArgumentException('Only pending requests can be cancelled.');
            }

            $user = auth()->user();
            $empId = HrmsLeaveAccess::authEmployeeId($user);
            $owns = $empId !== null && $empId === (int) $req->employeeId;
            $mayCancel = $owns
                || HrmsLeaveAccess::mayCancelAnyPendingLeave($user)
                || HrmsLeaveAccess::mayHrManagerCancelPendingLeave($user);

            if (! $mayCancel) {
                throw new InvalidArgumentException('You are not allowed to cancel this leave request.');
            }

            $trimmed = $note !== null ? trim($note) : '';

            $req->status = 'cancelled';
            $req->approvedBy = null;
            $req->approvalNote = $trimmed !== '' ? $trimmed : null;
            $req->approvedAt = null;
            $req->save();

            return $req->fresh(['employee', 'leaveType']);
        });
    }

    private function assertNoOverlap(int $employeeId, Carbon $start, Carbon $end, ?int $ignoreRequestId): void
    {
        $startS = $start->format('Y-m-d');
        $endS = $end->format('Y-m-d');

        $q = HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->where('startDate', '<=', $endS)
            ->where('endDate', '>=', $startS);

        if ($ignoreRequestId !== null) {
            $q->where('id', '!=', $ignoreRequestId);
        }

        if ($q->exists()) {
            throw new InvalidArgumentException('This employee already has overlapping pending or approved leave for those dates.');
        }
    }

    private function inclusiveCalendarDays(Carbon $from, Carbon $to): int
    {
        return (int) $from->diffInDays($to) + 1;
    }

    private function parseDate(mixed $value): Carbon
    {
        if ($value instanceof CarbonInterface) {
            return Carbon::parse($value->format('Y-m-d'))->startOfDay();
        }

        $s = trim((string) $value);
        if ($s === '') {
            throw new InvalidArgumentException('Leave dates are required.');
        }

        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $s, $m)) {
            return Carbon::createFromFormat('Y-m-d', "{$m[3]}-{$m[2]}-{$m[1]}")->startOfDay();
        }

        return Carbon::parse($s)->startOfDay();
    }
}
