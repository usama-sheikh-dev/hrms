<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsAttendance;
use App\Models\HrmsEmployee;
use App\Support\HrmsAttendanceStatuses;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

final class HrmsAttendanceService
{
    public function checkIn(
        int $employeeId,
        ?string $note = null,
        ?Carbon $at = null,
        ?int $markedByLoginId = null,
    ): HrmsAttendance {
        $this->assertActiveEmployee($employeeId);
        $at = $at ?? Carbon::now();
        $date = $at->format('Y-m-d');

        return DB::transaction(function () use ($employeeId, $date, $at, $note, $markedByLoginId): HrmsAttendance {
            /** @var HrmsAttendance|null $record */
            $record = HrmsAttendance::query()
                ->where('employeeId', $employeeId)
                ->whereDate('attendanceDate', $date)
                ->lockForUpdate()
                ->first();

            if ($record && $record->checkInTime !== null) {
                throw new LogicException('This employee has already checked in for '.$date.'.');
            }

            if (! $record) {
                $record = new HrmsAttendance([
                    'employeeId' => $employeeId,
                    'attendanceDate' => $date,
                ]);
            }

            $record->checkInTime = $at->format('H:i:s');
            $record->checkInNote = $note;
            $record->markedBy = $markedByLoginId;
            $this->applyAttendanceType($record, $this->statusAfterCheckIn($at));
            $record->save();

            return $record->fresh();
        });
    }

    public function checkOut(
        int $employeeId,
        ?string $note = null,
        ?Carbon $at = null,
        ?int $markedByLoginId = null,
    ): HrmsAttendance {
        $this->assertActiveEmployee($employeeId);
        $at = $at ?? Carbon::now();
        $date = $at->format('Y-m-d');

        return DB::transaction(function () use ($employeeId, $date, $at, $note, $markedByLoginId): HrmsAttendance {
            /** @var HrmsAttendance|null $record */
            $record = HrmsAttendance::query()
                ->where('employeeId', $employeeId)
                ->whereDate('attendanceDate', $date)
                ->lockForUpdate()
                ->first();

            if (! $record || $record->checkInTime === null) {
                throw new LogicException('Check-in is required before check-out for '.$date.'.');
            }

            if ($record->checkOutTime !== null) {
                throw new LogicException('This employee has already checked out for '.$date.'.');
            }

            $record->checkOutTime = $at->format('H:i:s');
            $record->checkOutNote = $note;
            if ($markedByLoginId !== null) {
                $record->markedBy = $markedByLoginId;
            }

            $dateStr = $record->attendanceDate instanceof Carbon
                ? $record->attendanceDate->format('Y-m-d')
                : (string) $record->attendanceDate;

            $hours = $this->diffHoursDecimal((string) $record->checkInTime, $record->checkOutTime, $dateStr);
            $record->totalHours = $hours;
            $this->applyAttendanceType($record, $this->statusAfterCheckOut($hours, (string) $record->checkInTime, $dateStr));
            $record->save();

            return $record->fresh();
        });
    }

    /**
     * Import a row from the official attendance sheet (name, title, wing, date, in, out, status).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function importSheetRow(array $attributes, ?int $markedByLoginId = null): HrmsAttendance
    {
        return DB::transaction(fn (): HrmsAttendance => $this->persistImportedSheetRow($attributes, $markedByLoginId));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function importSheetRows(array $rows, ?int $markedByLoginId = null): void
    {
        if ($rows === []) {
            return;
        }

        $payloads = [];
        foreach ($rows as $attributes) {
            $payloads[] = $this->importedSheetWriteAttributes($attributes, $markedByLoginId);
        }

        DB::transaction(function () use ($payloads): void {
        $dates = array_values(array_unique(array_column($payloads, 'attendanceDate')));
        $names = array_values(array_unique(array_column($payloads, 'employeeName')));

        $existingByKey = [];
        HrmsAttendance::query()
            ->whereIn('attendanceDate', $dates)
            ->whereIn('employeeName', $names)
            ->get(['id', 'attendanceDate', 'employeeName', 'wing'])
            ->each(function (HrmsAttendance $record) use (&$existingByKey): void {
                $existingByKey[$this->importedSheetMatchKey(
                    $record->attendanceDate instanceof \DateTimeInterface
                        ? $record->attendanceDate->format('Y-m-d')
                        : Carbon::parse((string) $record->attendanceDate)->format('Y-m-d'),
                    (string) $record->employeeName,
                    $record->wing !== null ? (string) $record->wing : null,
                )] = (int) $record->id;
            });

        $now = now();
        $toInsert = [];
        $pendingInsertIndex = [];

        foreach ($payloads as $row) {
            $key = $this->importedSheetMatchKey($row['attendanceDate'], $row['employeeName'], $row['wing']);
            $existingId = $existingByKey[$key] ?? null;
            if ($existingId !== null && $existingId > 0) {
                HrmsAttendance::query()->whereKey($existingId)->update([
                    'employeeId' => $row['employeeId'],
                    'employeeTitle' => $row['employeeTitle'],
                    'wing' => $row['wing'],
                    'checkInTime' => $row['checkInTime'],
                    'checkOutTime' => $row['checkOutTime'],
                    'attendanceTypeId' => $row['attendanceTypeId'],
                    'checkInNote' => $row['checkInNote'],
                    'checkOutNote' => $row['checkOutNote'],
                    'totalHours' => $row['totalHours'],
                    'markedBy' => $row['markedBy'],
                    'updatedAt' => $now,
                ]);
            } elseif (isset($pendingInsertIndex[$key])) {
                $toInsert[$pendingInsertIndex[$key]] = $row + [
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
            } else {
                $pendingInsertIndex[$key] = count($toInsert);
                $toInsert[] = $row + [
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ];
                $existingByKey[$key] = 0;
            }
        }

        if ($toInsert !== []) {
            foreach (array_chunk($toInsert, 100) as $batch) {
                HrmsAttendance::query()->insert($batch);
            }
        }
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function importedSheetWriteAttributes(array $attributes, ?int $markedByLoginId = null): array
    {
        foreach (['checkInTime', 'checkOutTime'] as $key) {
            if (
                isset($attributes[$key])
                && is_string($attributes[$key])
                && $attributes[$key] !== ''
                && preg_match('/^\d{2}:\d{2}$/', $attributes[$key])
            ) {
                $attributes[$key] .= ':00';
            }
        }

        $date = Carbon::parse((string) ($attributes['attendanceDate'] ?? ''))->format('Y-m-d');
        $name = trim((string) ($attributes['employeeName'] ?? ''));
        $wing = trim((string) ($attributes['wing'] ?? ''));
        $statusFields = HrmsAttendanceStatuses::resolveTypeFields(
            null,
            (string) ($attributes['status'] ?? HrmsAttendanceStatuses::ABSENT),
        );

        return [
            'employeeId' => null,
            'employeeName' => $name,
            'employeeTitle' => $attributes['employeeTitle'] ?? null,
            'wing' => $wing !== '' ? $wing : null,
            'attendanceDate' => $date,
            'checkInTime' => $attributes['checkInTime'] ?? null,
            'checkOutTime' => $attributes['checkOutTime'] ?? null,
            'attendanceTypeId' => $statusFields['attendanceTypeId'],
            'checkInNote' => null,
            'checkOutNote' => null,
            'totalHours' => null,
            'markedBy' => ($markedByLoginId !== null && $markedByLoginId > 0) ? $markedByLoginId : null,
        ];
    }

    private function importedSheetMatchKey(string $date, string $name, ?string $wing): string
    {
        return $date.'|'.$name.'|'.($wing ?? '');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persistImportedSheetRow(array $attributes, ?int $markedByLoginId = null): HrmsAttendance
    {
        $row = $this->importedSheetWriteAttributes($attributes, $markedByLoginId);
        $date = (string) $row['attendanceDate'];
        $name = (string) $row['employeeName'];
        $wing = $row['wing'] !== null ? trim((string) $row['wing']) : '';

        /** @var HrmsAttendance $record */
        $record = HrmsAttendance::query()
            ->where('attendanceDate', $date)
            ->where('employeeName', $name)
            ->when(
                $wing !== '',
                fn ($q) => $q->where('wing', $wing),
                fn ($q) => $q->whereNull('wing'),
            )
            ->first() ?? new HrmsAttendance;

        $record->fill($row);
        $record->save();

        return $record;
    }

    /**
     * Manual create/update for HR (full row).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function saveManual(array $attributes, ?int $markedByLoginId = null): HrmsAttendance
    {
        $employeeId = (int) ($attributes['employeeId'] ?? 0);
        $this->assertActiveEmployee($employeeId);
        $employee = HrmsEmployee::query()->find($employeeId);

        return DB::transaction(function () use ($attributes, $markedByLoginId, $employeeId, $employee): HrmsAttendance {
            foreach (['checkInTime', 'checkOutTime'] as $key) {
                if (
                    isset($attributes[$key])
                    && is_string($attributes[$key])
                    && $attributes[$key] !== ''
                    && preg_match('/^\d{2}:\d{2}$/', $attributes[$key])
                ) {
                    $attributes[$key] .= ':00';
                }
            }

            $date = Carbon::parse((string) ($attributes['attendanceDate'] ?? ''))->format('Y-m-d');

            if ($date > now()->format('Y-m-d')) {
                throw new InvalidArgumentException(
                    __('Attendance cannot be recorded for a future date. Please use today\'s date or an earlier date.')
                );
            }

            /** @var HrmsAttendance $record */
            $record = HrmsAttendance::query()
                ->where('employeeId', $employeeId)
                ->whereDate('attendanceDate', $date)
                ->lockForUpdate()
                ->first() ?? new HrmsAttendance;

            $statusFields = HrmsAttendanceStatuses::resolveTypeFields(
                $attributes['attendanceTypeId'] ?? null,
                (string) ($attributes['status'] ?? HrmsAttendanceStatuses::ABSENT),
            );
            $requestedStatus = $statusFields['name'];
            $preserveStatus = HrmsAttendanceStatuses::isKnown($requestedStatus);
            $employeeName = trim((string) ($attributes['employeeName'] ?? ''));
            if ($employeeName === '' && $employee) {
                $employeeName = $employee->full_name;
            }

            $employeeTitle = trim((string) ($attributes['employeeTitle'] ?? ''));
            $wing = trim((string) ($attributes['wing'] ?? ''));
            if ($employee && ($employeeTitle === '' || $wing === '')) {
                $employee->loadMissing([
                    'orgWing:id,departmentId',
                    'orgWing.department:id,name',
                    'orgSection:id,departmentId',
                    'orgSection.department:id,name',
                    'orgRegionalOffice:id,name',
                    'orgSubOffice:id,name',
                    'orgHead:id,departmentId',
                    'orgHead.department:id,name',
                    'designation:id,name',
                    'currentPosting',
                ]);

                if ($employeeTitle === '') {
                    $employeeTitle = trim((string) ($employee->designation?->name ?? ''));
                }

                if ($wing === '') {
                    $wing = \App\Support\HrmsAttendancePlacement::wingLabel($employee);
                }
            }

            $record->fill([
                'employeeId' => $employeeId,
                'employeeName' => $employeeName !== '' ? $employeeName : null,
                'employeeTitle' => $employeeTitle !== '' ? $employeeTitle : null,
                'wing' => $wing !== '' ? $wing : null,
                'attendanceDate' => $date,
                'checkInTime' => $attributes['checkInTime'] ?? null,
                'checkOutTime' => $attributes['checkOutTime'] ?? null,
                'attendanceTypeId' => $statusFields['attendanceTypeId'],
                'checkInNote' => $attributes['checkInNote'] ?? null,
                'checkOutNote' => $attributes['checkOutNote'] ?? null,
            ]);

            if ($markedByLoginId !== null && $markedByLoginId > 0) {
                $record->markedBy = $markedByLoginId;
            }

            if ($preserveStatus) {
                $record->totalHours = ($record->checkInTime && $record->checkOutTime)
                    ? $this->diffHoursDecimal(
                        (string) $record->checkInTime,
                        (string) $record->checkOutTime,
                        $date
                    )
                    : null;
            } elseif ($record->checkInTime && $record->checkOutTime) {
                $record->totalHours = $this->diffHoursDecimal(
                    (string) $record->checkInTime,
                    (string) $record->checkOutTime,
                    $date
                );
                $this->applyAttendanceType(
                    $record,
                    $this->statusAfterCheckOut(
                        (float) $record->totalHours,
                        (string) $record->checkInTime,
                        $date
                    )
                );
            } elseif ($record->checkInTime) {
                $record->totalHours = null;
                $this->applyAttendanceType(
                    $record,
                    $this->statusAfterCheckIn(
                        Carbon::parse($date.' '.(string) $record->checkInTime)
                    )
                );
            } else {
                $record->totalHours = null;
            }

            $record->save();

            return $record->fresh();
        });
    }

    public function diffHoursDecimal(string $checkInHms, string $checkOutHms, string $attendanceDate): float
    {
        $start = Carbon::parse($attendanceDate.' '.$checkInHms);
        $end = Carbon::parse($attendanceDate.' '.$checkOutHms);
        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->copy()->addDay();
        }

        return round($start->floatDiffInHours($end), 2);
    }

    /**
     * Mark each calendar day in the inclusive range as on leave (used after leave approval).
     * Clears check-in/out so the row reflects full-day leave.
     */
    public function markOnLeaveForDateRange(int $employeeId, string $startYmd, string $endYmd, ?int $markedByLoginId = null): void
    {
        $this->assertActiveEmployee($employeeId);

        $from = Carbon::parse($startYmd)->startOfDay();
        $to = Carbon::parse($endYmd)->startOfDay();

        if ($to->lt($from)) {
            throw new InvalidArgumentException('Invalid leave date range for attendance.');
        }

        DB::transaction(function () use ($employeeId, $from, $to, $markedByLoginId): void {
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $date = $d->format('Y-m-d');

                /** @var HrmsAttendance $record */
                $record = HrmsAttendance::query()
                    ->where('employeeId', $employeeId)
                    ->whereDate('attendanceDate', $date)
                    ->lockForUpdate()
                    ->first() ?? new HrmsAttendance;

                $record->fill([
                    'employeeId' => $employeeId,
                    'attendanceDate' => $date,
                    'checkInTime' => null,
                    'checkOutTime' => null,
                    'totalHours' => null,
                ]);
                $this->applyAttendanceType($record, HrmsAttendanceStatuses::ABSENT);

                if ($markedByLoginId !== null) {
                    $record->markedBy = $markedByLoginId;
                }

                $record->save();
            }
        });
    }

    /**
     * @return array{present: int, absent: int, late: int, half_day: int, on_leave: int, missing_check_out: int}
     */
    public function todaySummary(?Carbon $on = null): array
    {
        $on = $on ?? Carbon::today();
        $date = $on->format('Y-m-d');

        $base = HrmsAttendance::query()->whereDate('attendanceDate', $date);

        return [
            'present' => (clone $base)->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_PRESENT))->count(),
            'absent' => (clone $base)->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_ABSENT))->count(),
            'late' => (clone $base)->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_LATE))->count(),
            'half_day' => 0,
            'on_leave' => 0,
            'missing_check_out' => (clone $base)
                ->whereNotNull('checkInTime')
                ->whereNull('checkOutTime')
                ->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function monthlyStatusCounts(int $employeeId, int $year, int $month): array
    {
        $base = HrmsAttendance::query()
            ->where('employeeId', $employeeId)
            ->whereYear('attendanceDate', $year)
            ->whereMonth('attendanceDate', $month);

        return [
            'present' => (clone $base)->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_PRESENT))->count(),
            'absent' => (clone $base)->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_ABSENT))->count(),
            'late' => (clone $base)->where('attendanceTypeId', HrmsAttendanceStatuses::idForCode(\App\Models\HrmsAttendanceType::CODE_LATE))->count(),
            'half_day' => 0,
            'on_leave' => 0,
        ];
    }

    private function assertActiveEmployee(int $employeeId): void
    {
        $exists = HrmsEmployee::query()
            ->whereKey($employeeId)
            ->where('isActive', true)
            ->exists();

        if (! $exists) {
            throw new InvalidArgumentException('Employee not found or inactive.');
        }
    }

    private function applyAttendanceType(HrmsAttendance $record, ?string $statusName): void
    {
        $fields = HrmsAttendanceStatuses::resolveTypeFields(null, $statusName);
        $record->attendanceTypeId = $fields['attendanceTypeId'];
    }

    private function statusAfterCheckIn(Carbon $checkInAt): string
    {
        return HrmsAttendanceStatuses::PRESENT;
    }

    private function statusAfterCheckOut(float $totalHours, string $checkInHms, string $dateYmd): string
    {
        return HrmsAttendanceStatuses::PRESENT;
    }
}
