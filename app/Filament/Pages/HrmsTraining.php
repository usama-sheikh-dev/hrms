<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsEmployee;
use App\Models\HrmsTrainingEnrollment;
use App\Models\HrmsTrainingProgram;
use App\Models\HrmsTrainingSession;
use App\Services\Hrms\HrmsTrainingService;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class HrmsTraining extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Training';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = 'hrms/training';

    protected static ?string $slug = 'hrms/training';

    protected string $view = 'filament.pages.hrms-training';

    public string $alertType = '';

    public string $alertMessage = '';

    public bool $showAddProgram = false;

    public string $newTitle = '';

    public string $newDescription = '';

    public ?int $newDurationHours = null;

    public ?int $newTrainerId = null;

    public bool $showAddSession = false;

    public ?int $sessionTrainingId = null;

    public string $sessionDate = '';

    public string $startTime = '09:00';

    public string $endTime = '17:00';

    public string $sessionLocation = '';

    public ?int $sessionTrainerId = null;

    public bool $showAssign = false;

    public ?int $assignTrainingId = null;

    public ?int $assignEmployeeId = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && Hrms::can($user, 'HRMS_EMPLOYEES', 'read');
    }

    public static function canManage(): bool
    {
        return HrmsLeaveAccess::isHrOrAdmin(Auth::user());
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->sessionDate = now()->addWeek()->format('Y-m-d');
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function toggleAddProgram(): void
    {
        if (static::canManage()) {
            $this->showAddProgram = ! $this->showAddProgram;
        }
    }

    public function toggleAddSession(): void
    {
        if (static::canManage()) {
            $this->showAddSession = ! $this->showAddSession;
        }
    }

    public function toggleAssign(): void
    {
        if (static::canManage()) {
            $this->showAssign = ! $this->showAssign;
        }
    }

    public function saveProgram(): void
    {
        if (! static::canManage()) {
            return;
        }

        $this->validate([
            'newTitle' => ['required', 'string', 'max:200'],
            'newDescription' => ['nullable', 'string'],
            'newDurationHours' => ['nullable', 'integer', 'min:1', 'max:999'],
            'newTrainerId' => ['nullable', 'integer', 'exists:hrms_employees,id'],
        ]);

        try {
            app(HrmsTrainingService::class)->createProgram([
                'title' => $this->newTitle,
                'description' => $this->newDescription,
                'durationHours' => $this->newDurationHours,
                'trainerId' => $this->newTrainerId,
            ]);

            $this->resetProgramForm();
            $this->showAddProgram = false;
            $this->alertType = 'success';
            $this->alertMessage = 'Training program created.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function saveSession(): void
    {
        if (! static::canManage()) {
            return;
        }

        $this->validate([
            'sessionTrainingId' => ['required', 'integer', 'exists:hrms_training_programs,id'],
            'sessionDate' => ['required', 'date'],
            'startTime' => ['required'],
            'endTime' => ['required'],
            'sessionLocation' => ['nullable', 'string', 'max:255'],
            'sessionTrainerId' => ['nullable', 'integer', 'exists:hrms_employees,id'],
        ]);

        try {
            app(HrmsTrainingService::class)->createSession([
                'trainingId' => (int) $this->sessionTrainingId,
                'sessionDate' => $this->sessionDate,
                'startTime' => $this->startTime,
                'endTime' => $this->endTime,
                'location' => $this->sessionLocation,
                'trainerId' => $this->sessionTrainerId,
            ]);

            $this->showAddSession = false;
            $this->alertType = 'success';
            $this->alertMessage = 'Session scheduled.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function assignEmployee(): void
    {
        if (! static::canManage()) {
            return;
        }

        $this->validate([
            'assignTrainingId' => ['required', 'integer', 'exists:hrms_training_programs,id'],
            'assignEmployeeId' => ['required', 'integer', 'exists:hrms_employees,id'],
        ]);

        try {
            app(HrmsTrainingService::class)->assignEnrollment(
                (int) $this->assignTrainingId,
                (int) $this->assignEmployeeId,
            );

            $this->assignEmployeeId = null;
            $this->showAssign = false;
            $this->alertType = 'success';
            $this->alertMessage = 'Employee assigned to program.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function setEnrollmentStatus(int $enrollmentId, string $status): void
    {
        if (! static::canManage()) {
            return;
        }

        try {
            app(HrmsTrainingService::class)->updateEnrollmentStatus($enrollmentId, $status);
            $this->alertType = 'success';
            $this->alertMessage = 'Enrollment updated.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function setSessionStatus(int $sessionId, string $status): void
    {
        if (! static::canManage()) {
            return;
        }

        try {
            app(HrmsTrainingService::class)->updateSessionStatus($sessionId, $status);
            $this->alertType = 'success';
            $this->alertMessage = 'Session updated.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    private function resetProgramForm(): void
    {
        $this->newTitle = '';
        $this->newDescription = '';
        $this->newDurationHours = null;
        $this->newTrainerId = null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $employeeOptions = HrmsEmployee::query()
            ->where('isActive', true)
            ->where('status', 'active')
            ->orderBy('lastName')
            ->orderBy('firstName')
            ->get(['id', 'firstName', 'lastName', 'employeeCode']);

        $programs = HrmsTrainingProgram::query()
            ->with('trainer')
            ->withCount(['enrollments', 'sessions'])
            ->orderByDesc('createdAt')
            ->get()
            ->map(fn (HrmsTrainingProgram $p): array => [
                'id' => $p->id,
                'title' => $p->title,
                'description' => $p->description,
                'durationHours' => $p->durationHours,
                'trainerName' => $p->trainer ? trim($p->trainer->firstName.' '.$p->trainer->lastName) : '—',
                'status' => $p->status,
                'enrollments_count' => $p->enrollments_count,
                'sessions_count' => $p->sessions_count,
            ]);

        $sessions = HrmsTrainingSession::query()
            ->with(['program', 'trainer'])
            ->orderByDesc('sessionDate')
            ->orderBy('startTime')
            ->limit(50)
            ->get()
            ->map(fn (HrmsTrainingSession $s): array => [
                'id' => $s->id,
                'programTitle' => $s->program?->title ?? '—',
                'sessionDate' => $s->sessionDate?->format('Y-m-d'),
                'timeRange' => $s->formattedTimeRange(),
                'location' => $s->location ?? '—',
                'trainerName' => $s->trainer ? trim($s->trainer->firstName.' '.$s->trainer->lastName) : '—',
                'status' => $s->status,
            ]);

        $enrollments = HrmsTrainingEnrollment::query()
            ->with(['employee', 'program'])
            ->orderByDesc('createdAt')
            ->limit(100)
            ->get()
            ->map(fn (HrmsTrainingEnrollment $e): array => [
                'id' => $e->id,
                'employeeName' => trim(($e->employee?->firstName ?? '').' '.($e->employee?->lastName ?? '')),
                'programTitle' => $e->program?->title ?? '—',
                'status' => $e->status,
                'completedAt' => $e->completedAt?->format('Y-m-d H:i'),
                'assignedAt' => $e->createdAt?->format('Y-m-d'),
            ]);

        return [
            'breadcrumbLabel' => 'Training',
            'canManage' => static::canManage(),
            'programs' => $programs,
            'sessions' => $sessions,
            'enrollments' => $enrollments,
            'employeeOptions' => $employeeOptions,
            'activePrograms' => $programs->where('status', 'active')->count(),
            'myTrainingUrl' => HrmsLeaveAccess::authEmployeeId(auth()->user()) ? MyHrmsTraining::getUrl() : null,
        ];
    }
}
