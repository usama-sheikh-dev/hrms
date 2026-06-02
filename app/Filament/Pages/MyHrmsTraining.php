<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsTrainingEnrollment;
use App\Models\HrmsTrainingSession;
use App\Services\Hrms\HrmsTrainingService;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class MyHrmsTraining extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My training';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = 'hrms/my-training';

    protected static ?string $slug = 'hrms/my-training';

    protected string $view = 'filament.pages.my-hrms-training';

    public string $alertType = '';

    public string $alertMessage = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null
            && Hrms::can($user, 'HRMS_EMPLOYEES', 'read')
            && HrmsLeaveAccess::authEmployeeId($user) !== null;
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function startProgress(int $enrollmentId): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
        if (! $empId) {
            return;
        }

        try {
            app(HrmsTrainingService::class)->updateEnrollmentStatus($enrollmentId, 'in_progress', $empId);
            $this->alertType = 'success';
            $this->alertMessage = 'Marked as in progress.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function dropEnrollment(int $enrollmentId): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
        if (! $empId) {
            return;
        }

        try {
            app(HrmsTrainingService::class)->updateEnrollmentStatus($enrollmentId, 'dropped', $empId);
            $this->alertType = 'success';
            $this->alertMessage = 'Enrollment dropped.';
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
        $metrics = app(HrmsTrainingService::class)->metricsForEmployee($empId);

        $trainingIds = HrmsTrainingEnrollment::query()
            ->where('employeeId', $empId)
            ->whereIn('status', ['assigned', 'in_progress', 'completed'])
            ->pluck('trainingId');

        $enrollments = HrmsTrainingEnrollment::query()
            ->where('employeeId', $empId)
            ->where('status', '!=', 'dropped')
            ->with('program')
            ->orderByDesc('createdAt')
            ->get()
            ->map(fn (HrmsTrainingEnrollment $e): array => [
                'id' => $e->id,
                'programTitle' => $e->program?->title ?? '—',
                'description' => $e->program?->description,
                'durationHours' => $e->program?->durationHours,
                'status' => $e->status,
                'completedAt' => $e->completedAt?->format('Y-m-d'),
                'assignedAt' => $e->createdAt?->format('Y-m-d'),
                'canStart' => $e->status === 'assigned',
                'canDrop' => $e->status === 'assigned',
            ]);

        $sessions = HrmsTrainingSession::query()
            ->whereIn('trainingId', $trainingIds)
            ->where('status', 'scheduled')
            ->where('sessionDate', '>=', now()->toDateString())
            ->with('program')
            ->orderBy('sessionDate')
            ->orderBy('startTime')
            ->get()
            ->map(fn (HrmsTrainingSession $s): array => [
                'programTitle' => $s->program?->title ?? '—',
                'sessionDate' => $s->sessionDate?->format('Y-m-d'),
                'timeRange' => $s->formattedTimeRange(),
                'location' => $s->location ?? '—',
            ]);

        return [
            'metrics' => $metrics,
            'enrollments' => $enrollments,
            'upcomingSessions' => $sessions,
            'hrTrainingUrl' => HrmsTraining::getUrl(),
        ];
    }
}
