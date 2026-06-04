<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsTrainingEnrollment;
use App\Models\HrmsTrainingProgram;
use App\Models\HrmsTrainingSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class HrmsTrainingService
{
    /**
     * @param  array{title: string, description?: ?string, durationHours?: ?int, trainerId?: ?int, status?: string}  $data
     */
    public function createProgram(array $data): HrmsTrainingProgram
    {
        return HrmsTrainingProgram::query()->create([
            'title' => trim($data['title']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'durationHours' => isset($data['durationHours']) && $data['durationHours'] !== ''
                ? max(1, (int) $data['durationHours'])
                : null,
            'trainerId' => filled($data['trainerId'] ?? null) ? (int) $data['trainerId'] : null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    /**
     * @param  array{trainingId: int, sessionDate: string, startTime: string, endTime: string, location?: ?string, trainerId?: ?int}  $data
     */
    public function createSession(array $data): HrmsTrainingSession
    {
        $program = HrmsTrainingProgram::query()->findOrFail($data['trainingId']);
        if ($program->status !== 'active') {
            throw new InvalidArgumentException('Sessions can only be added to active programs.');
        }

        return HrmsTrainingSession::query()->create([
            'trainingId' => (int) $data['trainingId'],
            'sessionDate' => $data['sessionDate'],
            'startTime' => $this->normalizeTime($data['startTime']),
            'endTime' => $this->normalizeTime($data['endTime']),
            'location' => filled($data['location'] ?? null) ? trim((string) $data['location']) : null,
            'trainerId' => filled($data['trainerId'] ?? null) ? (int) $data['trainerId'] : $program->trainerId,
            'status' => 'scheduled',
        ]);
    }

    public function assignEnrollment(int $trainingId, int $employeeId): HrmsTrainingEnrollment
    {
        return DB::transaction(function () use ($trainingId, $employeeId): HrmsTrainingEnrollment {
            $program = HrmsTrainingProgram::query()->lockForUpdate()->findOrFail($trainingId);
            if ($program->status !== 'active') {
                throw new InvalidArgumentException('Cannot assign employees to an inactive program.');
            }

            $exists = HrmsTrainingEnrollment::query()
                ->where('trainingId', $trainingId)
                ->where('employeeId', $employeeId)
                ->where('status', '!=', 'dropped')
                ->exists();

            if ($exists) {
                throw new InvalidArgumentException('This employee is already enrolled in this program.');
            }

            $capacity = max(1, (int) ($program->capacity ?? 25));
            $enrolled = HrmsTrainingEnrollment::query()
                ->where('trainingId', $trainingId)
                ->where('status', '!=', 'dropped')
                ->count();
            if ($enrolled >= $capacity) {
                throw new InvalidArgumentException('This training program is full.');
            }

            $dropped = HrmsTrainingEnrollment::query()
                ->where('trainingId', $trainingId)
                ->where('employeeId', $employeeId)
                ->where('status', 'dropped')
                ->first();

            if ($dropped) {
                $dropped->status = 'assigned';
                $dropped->completedAt = null;
                $dropped->save();

                return $dropped->fresh(['program', 'employee']);
            }

            return HrmsTrainingEnrollment::query()->create([
                'trainingId' => $trainingId,
                'employeeId' => $employeeId,
                'status' => 'assigned',
            ])->load(['program', 'employee']);
        });
    }

    public function updateEnrollmentStatus(int $enrollmentId, string $status, ?int $actorEmployeeId = null): HrmsTrainingEnrollment
    {
        if (! in_array($status, HrmsTrainingEnrollment::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid enrollment status.');
        }

        return DB::transaction(function () use ($enrollmentId, $status, $actorEmployeeId): HrmsTrainingEnrollment {
            /** @var HrmsTrainingEnrollment $row */
            $row = HrmsTrainingEnrollment::query()->lockForUpdate()->findOrFail($enrollmentId);

            if ($actorEmployeeId !== null && (int) $row->employeeId !== $actorEmployeeId) {
                throw new InvalidArgumentException('You can only update your own enrollment.');
            }

            if ($actorEmployeeId !== null) {
                if ($status === 'dropped' && $row->status === 'assigned') {
                    $row->status = 'dropped';
                    $row->completedAt = null;
                    $row->save();

                    return $row->fresh(['program', 'employee']);
                }
                if ($status === 'in_progress' && $row->status === 'assigned') {
                    $row->status = 'in_progress';
                    $row->save();

                    return $row->fresh(['program', 'employee']);
                }
                throw new InvalidArgumentException('This status change is not allowed.');
            }

            $row->status = $status;
            if ($status === 'completed') {
                $row->completedAt = now();
            } else {
                $row->completedAt = null;
            }
            $row->save();

            return $row->fresh(['program', 'employee']);
        });
    }

    public function updateSessionStatus(int $sessionId, string $status): HrmsTrainingSession
    {
        if (! in_array($status, HrmsTrainingSession::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid session status.');
        }

        /** @var HrmsTrainingSession $session */
        $session = HrmsTrainingSession::query()->findOrFail($sessionId);
        $session->status = $status;
        $session->save();

        return $session->fresh(['program', 'trainer']);
    }

    /**
     * @return array{total: int, assigned: int, in_progress: int, completed: int, activePrograms: int}
     */
    public function metricsForEmployee(int $employeeId): array
    {
        $rows = HrmsTrainingEnrollment::query()
            ->where('employeeId', $employeeId)
            ->where('status', '!=', 'dropped')
            ->get(['status']);

        return [
            'total' => $rows->count(),
            'assigned' => $rows->where('status', 'assigned')->count(),
            'in_progress' => $rows->where('status', 'in_progress')->count(),
            'completed' => $rows->where('status', 'completed')->count(),
            'activePrograms' => HrmsTrainingProgram::query()->where('status', 'active')->count(),
        ];
    }

    private function normalizeTime(string $time): string
    {
        if (strlen($time) === 5) {
            return $time.':00';
        }

        return $time;
    }
}
