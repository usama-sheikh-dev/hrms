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
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class HrmsTraining extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Training';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_TRAINING_PROGRAMS;

    protected static ?string $slug = HrmsRouting::PAGE_TRAINING_PROGRAMS;

    protected string $view = 'filament.pages.hrms-training';

    public const TAB_PROGRAMS = 'programs';

    public const TAB_SESSIONS = 'sessions';

    public const TAB_ENROLLMENTS = 'enrollments';

    public string $activeTab = self::TAB_PROGRAMS;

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

    public string $tableSearch = '';

    public string $statusFilter = 'all';

    /** all | program id (sessions & enrollments tabs). */
    public string $programFilter = 'all';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        if ($user === null) {
            return false;
        }

        if (Hrms::can($user, 'HRMS_EMPLOYEES', 'read')) {
            return true;
        }

        return MyHrmsTraining::canAccess();
    }

    public static function canManage(): bool
    {
        return HrmsLeaveAccess::isHrOrAdmin(Auth::user());
    }

    public function mount(): void
    {
        $user = Auth::user();

        if ($user !== null
            && ! Hrms::can($user, 'HRMS_EMPLOYEES', 'read')
            && MyHrmsTraining::canAccess()) {
            $this->redirect(HrmsRouting::pageUrl(HrmsRouting::PAGE_MY_TRAININGS));

            return;
        }

        abort_unless($user !== null && Hrms::can($user, 'HRMS_EMPLOYEES', 'read'), 403);
        $this->sessionDate = now()->addWeek()->format('Y-m-d');

        $tab = request()->query('tab');
        if (is_string($tab) && $tab !== '') {
            $this->setActiveTab($tab);
        }
    }

    public function setActiveTab(string $tab): void
    {
        if (! in_array($tab, [self::TAB_PROGRAMS, self::TAB_SESSIONS, self::TAB_ENROLLMENTS], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->showAddProgram = false;
        $this->showAddSession = false;
        $this->showAssign = false;
        $this->resetFilters();
    }

    public function resetFilters(): void
    {
        $this->tableSearch = '';
        $this->statusFilter = 'all';
        $this->programFilter = 'all';
    }

    public function getPanelTitle(): string
    {
        return match ($this->activeTab) {
            self::TAB_PROGRAMS => __('Training programs'),
            self::TAB_SESSIONS => __('Scheduled sessions'),
            self::TAB_ENROLLMENTS => __('Employee enrollments'),
            default => __('Training'),
        };
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function toggleAddProgram(): void
    {
        if (! static::canManage()) {
            return;
        }

        $this->activeTab = self::TAB_PROGRAMS;
        $this->showAddSession = false;
        $this->showAssign = false;
        $this->showAddProgram = ! $this->showAddProgram;
    }

    public function toggleAddSession(): void
    {
        if (! static::canManage()) {
            return;
        }

        $this->activeTab = self::TAB_SESSIONS;
        $this->showAddProgram = false;
        $this->showAssign = false;
        $this->showAddSession = ! $this->showAddSession;
    }

    public function toggleAssign(): void
    {
        if (! static::canManage()) {
            return;
        }

        $this->activeTab = self::TAB_ENROLLMENTS;
        $this->showAddProgram = false;
        $this->showAddSession = false;
        $this->showAssign = ! $this->showAssign;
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
            $this->activeTab = self::TAB_PROGRAMS;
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
            $this->activeTab = self::TAB_SESSIONS;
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
            $this->activeTab = self::TAB_ENROLLMENTS;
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

        $programs = $this->filterPrograms(
            HrmsTrainingProgram::query()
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
                ])
        );

        $sessions = $this->filterSessions(
            HrmsTrainingSession::query()
                ->with(['program', 'trainer'])
                ->orderByDesc('sessionDate')
                ->orderBy('startTime')
                ->get()
                ->map(fn (HrmsTrainingSession $s): array => [
                    'id' => $s->id,
                    'programTitle' => $s->program?->title ?? '—',
                    'sessionDate' => $s->sessionDate?->format('Y-m-d'),
                    'timeRange' => $s->formattedTimeRange(),
                    'location' => $s->location ?? '—',
                    'trainerName' => $s->trainer ? trim($s->trainer->firstName.' '.$s->trainer->lastName) : '—',
                    'status' => $s->status,
                    'trainingId' => $s->trainingId,
                ])
        );

        $enrollments = $this->filterEnrollments(
            HrmsTrainingEnrollment::query()
                ->with(['employee', 'program'])
                ->orderByDesc('createdAt')
                ->get()
                ->map(fn (HrmsTrainingEnrollment $e): array => [
                    'id' => $e->id,
                    'employeeName' => trim(($e->employee?->firstName ?? '').' '.($e->employee?->lastName ?? '')),
                    'programTitle' => $e->program?->title ?? '—',
                    'status' => $e->status,
                    'completedAt' => $e->completedAt?->format('Y-m-d H:i'),
                    'assignedAt' => $e->createdAt?->format('Y-m-d'),
                    'trainingId' => $e->trainingId,
                ])
        );

        $allPrograms = HrmsTrainingProgram::query()
            ->orderBy('title')
            ->get(['id', 'title', 'status']);

        return [
            'breadcrumbLabel' => 'Training',
            'canManage' => static::canManage(),
            'activeTab' => $this->activeTab,
            'panelTitle' => $this->getPanelTitle(),
            'programs' => $programs,
            'sessions' => $sessions,
            'enrollments' => $enrollments,
            'employeeOptions' => $employeeOptions,
            'allPrograms' => $allPrograms,
            'statusFilterOptions' => $this->statusFilterOptionsForActiveTab(),
            'programFilterOptions' => $this->programFilterOptionsForActiveTab(),
            'searchPlaceholder' => $this->searchPlaceholderForActiveTab(),
            'showFiltersReset' => filled(trim($this->tableSearch))
                || $this->statusFilter !== 'all'
                || $this->programFilter !== 'all',
        ];
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function programFilterOptionsForActiveTab(): array
    {
        if ($this->activeTab === self::TAB_PROGRAMS) {
            return [];
        }

        $options = [['id' => 'all', 'name' => __('All programs')]];

        foreach (HrmsTrainingProgram::query()->orderBy('title')->get(['id', 'title']) as $program) {
            $options[] = ['id' => (string) $program->id, 'name' => $program->title];
        }

        return $options;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function statusFilterOptionsForActiveTab(): array
    {
        return match ($this->activeTab) {
            self::TAB_PROGRAMS => [
                ['id' => 'all', 'name' => __('All statuses')],
                ['id' => 'active', 'name' => __('Active')],
                ['id' => 'inactive', 'name' => __('Inactive')],
            ],
            self::TAB_SESSIONS => [
                ['id' => 'all', 'name' => __('All statuses')],
                ['id' => 'scheduled', 'name' => __('Scheduled')],
                ['id' => 'completed', 'name' => __('Completed')],
                ['id' => 'cancelled', 'name' => __('Cancelled')],
            ],
            self::TAB_ENROLLMENTS => [
                ['id' => 'all', 'name' => __('All statuses')],
                ['id' => 'assigned', 'name' => __('Assigned')],
                ['id' => 'in_progress', 'name' => __('In progress')],
                ['id' => 'completed', 'name' => __('Completed')],
                ['id' => 'dropped', 'name' => __('Dropped')],
            ],
            default => [['id' => 'all', 'name' => __('All statuses')]],
        };
    }

    private function searchPlaceholderForActiveTab(): string
    {
        return match ($this->activeTab) {
            self::TAB_PROGRAMS => __('Search by title or trainer'),
            self::TAB_SESSIONS => __('Search by program, location, trainer'),
            self::TAB_ENROLLMENTS => __('Search by employee or program'),
            default => __('Search...'),
        };
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $programs
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function filterPrograms(\Illuminate\Support\Collection $programs): \Illuminate\Support\Collection
    {
        $search = mb_strtolower(trim($this->tableSearch));

        return $programs->filter(function (array $p) use ($search): bool {
            if ($this->statusFilter !== 'all' && ($p['status'] ?? '') !== $this->statusFilter) {
                return false;
            }

            if ($search === '') {
                return true;
            }

            return str_contains(mb_strtolower((string) ($p['title'] ?? '')), $search)
                || str_contains(mb_strtolower((string) ($p['trainerName'] ?? '')), $search)
                || str_contains(mb_strtolower((string) ($p['description'] ?? '')), $search);
        })->values();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $sessions
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function filterSessions(\Illuminate\Support\Collection $sessions): \Illuminate\Support\Collection
    {
        $search = mb_strtolower(trim($this->tableSearch));

        return $sessions->filter(function (array $s) use ($search): bool {
            if ($this->programFilter !== 'all' && (string) ($s['trainingId'] ?? '') !== $this->programFilter) {
                return false;
            }

            if ($this->statusFilter !== 'all' && ($s['status'] ?? '') !== $this->statusFilter) {
                return false;
            }

            if ($search === '') {
                return true;
            }

            return str_contains(mb_strtolower((string) ($s['programTitle'] ?? '')), $search)
                || str_contains(mb_strtolower((string) ($s['location'] ?? '')), $search)
                || str_contains(mb_strtolower((string) ($s['trainerName'] ?? '')), $search)
                || str_contains(mb_strtolower((string) ($s['sessionDate'] ?? '')), $search);
        })->values();
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $enrollments
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function filterEnrollments(\Illuminate\Support\Collection $enrollments): \Illuminate\Support\Collection
    {
        $search = mb_strtolower(trim($this->tableSearch));

        return $enrollments->filter(function (array $e) use ($search): bool {
            if ($this->programFilter !== 'all' && (string) ($e['trainingId'] ?? '') !== $this->programFilter) {
                return false;
            }

            if ($this->statusFilter !== 'all' && ($e['status'] ?? '') !== $this->statusFilter) {
                return false;
            }

            if ($search === '') {
                return true;
            }

            return str_contains(mb_strtolower((string) ($e['employeeName'] ?? '')), $search)
                || str_contains(mb_strtolower((string) ($e['programTitle'] ?? '')), $search);
        })->values();
    }
}
