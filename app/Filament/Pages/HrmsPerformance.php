<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsEmployee;
use App\Models\HrmsPerformanceFeedback;
use App\Models\HrmsPerformanceGoal;
use App\Models\HrmsPerformanceReview;
use App\Services\Hrms\HrmsPerformanceService;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsPerformanceAccess;
use App\Support\HrmsPerformanceHierarchy;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class HrmsPerformance extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'Performance';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = 'hrms/performance';

    protected static ?string $slug = 'hrms/performance';

    protected string $view = 'filament.pages.hrms-performance';

    public string $alertType = '';

    public string $alertMessage = '';

    public ?int $employeeFilter = null;

    public ?int $wingFilter = null;

    public ?int $sectionFilter = null;

    public ?string $roleLevelFilter = null;

    public bool $showAddGoal = false;

    public string $goalTitle = '';

    public string $goalDescription = '';

    public string $goalTargetValue = '';

    public string $goalDeadline = '';

    public bool $showAddReview = false;

    public string $reviewPeriod = '';

    public ?float $reviewScore = null;

    public string $reviewComments = '';

    public string $reviewedAt = '';

    public bool $showAddFeedback = false;

    public string $feedbackType = 'manager';

    public string $feedbackContent = '';

    public bool $feedbackAnonymous = false;

    public static function canAccess(): bool
    {
        return HrmsPerformanceAccess::canAccessTeamPerformance(Auth::user());
    }

    public static function canManageTeam(): bool
    {
        return HrmsPerformanceAccess::canAccessTeamPerformance(Auth::user());
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->reviewPeriod = 'Q'.ceil(now()->month / 3).' '.now()->year;
        $this->reviewedAt = now()->format('Y-m-d');

        if (static::canManageTeam() || HrmsPerformanceAccess::canManageAll(Auth::user())) {
            $first = $this->filteredEmployeeOptions()->first()
                ?? $this->manageableEmployeeOptions()->first();
            $this->employeeFilter = $first ? (int) $first->id : null;
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function updatedEmployeeFilter(): void
    {
        $this->showAddGoal = false;
        $this->showAddReview = false;
        $this->showAddFeedback = false;
    }

    public function updatedWingFilter(): void
    {
        $this->sectionFilter = null;
        $this->syncEmployeeFilterToFilters();
    }

    public function updatedSectionFilter(): void
    {
        $this->syncEmployeeFilterToFilters();
    }

    public function updatedRoleLevelFilter(): void
    {
        $this->syncEmployeeFilterToFilters();
    }

    private function syncEmployeeFilterToFilters(): void
    {
        $first = $this->filteredEmployeeOptions()->first();
        $this->employeeFilter = $first ? (int) $first->id : null;
        $this->showAddGoal = false;
        $this->showAddReview = false;
        $this->showAddFeedback = false;
    }

    public function toggleAddGoal(): void
    {
        if ($this->employeeFilter) {
            $this->showAddGoal = ! $this->showAddGoal;
        }
    }

    public function toggleAddReview(): void
    {
        if ($this->employeeFilter && static::canManageTeam()) {
            $this->showAddReview = ! $this->showAddReview;
        }
    }

    public function toggleAddFeedback(): void
    {
        if ($this->employeeFilter && static::canManageTeam()) {
            $this->showAddFeedback = ! $this->showAddFeedback;
        }
    }

    public function saveGoal(): void
    {
        if (! $this->employeeFilter) {
            return;
        }

        $this->validate([
            'goalTitle' => ['required', 'string', 'max:200'],
            'goalDescription' => ['nullable', 'string'],
            'goalTargetValue' => ['nullable', 'string', 'max:100'],
            'goalDeadline' => ['nullable', 'date'],
        ]);

        try {
            app(HrmsPerformanceService::class)->createGoal([
                'employeeId' => (int) $this->employeeFilter,
                'title' => $this->goalTitle,
                'description' => $this->goalDescription,
                'targetValue' => $this->goalTargetValue,
                'deadline' => $this->goalDeadline ?: null,
            ], Auth::user());

            $this->resetGoalForm();
            $this->showAddGoal = false;
            $this->flashSuccess(__('Goal created.'));
        } catch (InvalidArgumentException $e) {
            $this->flashError($e->getMessage());
        }
    }

    public function setGoalStatus(int $goalId, string $status): void
    {
        try {
            app(HrmsPerformanceService::class)->updateGoalStatus($goalId, $status, Auth::user());
            $this->flashSuccess(__('Goal updated.'));
        } catch (InvalidArgumentException $e) {
            $this->flashError($e->getMessage());
        }
    }

    public function saveReview(): void
    {
        if (! $this->employeeFilter) {
            return;
        }

        $reviewerId = HrmsLeaveAccess::authEmployeeId(Auth::user());
        if (! $reviewerId) {
            $this->flashError(__('Link an employee profile to submit reviews.'));

            return;
        }

        $this->validate([
            'reviewPeriod' => ['required', 'string', 'max:50'],
            'reviewScore' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'reviewComments' => ['nullable', 'string'],
            'reviewedAt' => ['nullable', 'date'],
        ]);

        try {
            app(HrmsPerformanceService::class)->createReview([
                'employeeId' => (int) $this->employeeFilter,
                'reviewerId' => (int) $reviewerId,
                'reviewPeriod' => $this->reviewPeriod,
                'score' => $this->reviewScore,
                'comments' => $this->reviewComments,
                'reviewedAt' => $this->reviewedAt ?: null,
            ], Auth::user());

            $this->showAddReview = false;
            $this->flashSuccess(__('Review saved as draft.'));
        } catch (InvalidArgumentException $e) {
            $this->flashError($e->getMessage());
        }
    }

    public function submitReview(int $reviewId): void
    {
        try {
            app(HrmsPerformanceService::class)->submitReview($reviewId, Auth::user());
            $this->flashSuccess(__('Review submitted to employee.'));
        } catch (InvalidArgumentException $e) {
            $this->flashError($e->getMessage());
        }
    }

    public function saveFeedback(): void
    {
        if (! $this->employeeFilter) {
            return;
        }

        $givenBy = HrmsLeaveAccess::authEmployeeId(Auth::user());
        if (! $givenBy) {
            $this->flashError(__('Link an employee profile to give feedback.'));

            return;
        }

        $this->validate([
            'feedbackType' => ['required', 'in:manager,peer,self'],
            'feedbackContent' => ['required', 'string'],
        ]);

        try {
            app(HrmsPerformanceService::class)->submitFeedback([
                'employeeId' => (int) $this->employeeFilter,
                'givenBy' => (int) $givenBy,
                'type' => $this->feedbackType,
                'content' => $this->feedbackContent,
                'isAnonymous' => $this->feedbackAnonymous,
            ], Auth::user());

            $this->feedbackContent = '';
            $this->showAddFeedback = false;
            $this->flashSuccess(__('Feedback recorded.'));
        } catch (InvalidArgumentException $e) {
            $this->flashError($e->getMessage());
        }
    }

    private function resetGoalForm(): void
    {
        $this->goalTitle = '';
        $this->goalDescription = '';
        $this->goalTargetValue = '';
        $this->goalDeadline = '';
    }

    private function flashSuccess(string $message): void
    {
        $this->alertType = 'success';
        $this->alertMessage = $message;
    }

    private function flashError(string $message): void
    {
        $this->alertType = 'error';
        $this->alertMessage = $message;
    }

  /**
     * @return \Illuminate\Support\Collection<int, HrmsEmployee>
     */
    private function manageableEmployeeOptions()
    {
        $user = Auth::user();
        $empId = HrmsLeaveAccess::authEmployeeId($user);

        if (HrmsPerformanceAccess::canManageAll($user)) {
            return HrmsPerformanceHierarchy::manageableEmployees((int) $empId, true);
        }

        return $empId
            ? HrmsPerformanceHierarchy::manageableEmployees((int) $empId)
            : collect();
    }

    /**
     * @return \Illuminate\Support\Collection<int, HrmsEmployee>
     */
    private function filteredEmployeeOptions()
    {
        $options = $this->manageableEmployeeOptions();

        if ($this->wingFilter) {
            $options = $options->filter(
                fn (HrmsEmployee $e): bool => (int) $e->orgWingId === (int) $this->wingFilter,
            );
        }

        if ($this->sectionFilter) {
            $options = $options->filter(function (HrmsEmployee $e): bool {
                if ((int) $e->orgSectionId === (int) $this->sectionFilter) {
                    return true;
                }

                if ($e->orgSubSection1Id) {
                    return (int) \App\Models\HrmsOrgSection1::query()
                        ->whereKey($e->orgSubSection1Id)
                        ->value('sectionId') === (int) $this->sectionFilter;
                }

                return false;
            });
        }

        if (filled($this->roleLevelFilter)) {
            $options = $options->filter(
                fn (HrmsEmployee $e): bool => $e->roleLevelCode === $this->roleLevelFilter,
            );
        }

        return $options->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        $authEmpId = HrmsLeaveAccess::authEmployeeId($user);
        $canManageAll = HrmsPerformanceAccess::canManageAll($user);
        $canManageTeam = static::canManageTeam();
        $hasHqWideAccess = HrmsPerformanceHierarchy::reviewerHasHqWideAccess($user);
        $employeeOptions = $this->filteredEmployeeOptions();

        $selectedId = $this->employeeFilter;
        if ($selectedId && ! $employeeOptions->contains('id', $selectedId)) {
            $selectedId = $employeeOptions->first()?->id;
            $this->employeeFilter = $selectedId;
        }

        if ($selectedId && ! $canManageAll && ! $hasHqWideAccess && $authEmpId) {
            abort_unless(
                HrmsPerformanceAccess::canViewEmployee($user, (int) $selectedId),
                403,
            );
        }

        $goals = collect();
        $reviews = collect();
        $feedback = collect();

        if ($selectedId) {
            $goals = HrmsPerformanceGoal::query()
                ->where('employeeId', $selectedId)
                ->orderByDesc('createdAt')
                ->get()
                ->map(fn (HrmsPerformanceGoal $g): array => [
                    'id' => $g->id,
                    'title' => $g->title,
                    'targetValue' => $g->targetValue,
                    'deadline' => $g->deadline?->format('Y-m-d'),
                    'status' => $g->status,
                ]);

            $reviews = HrmsPerformanceReview::query()
                ->with('reviewer')
                ->where('employeeId', $selectedId)
                ->orderByDesc('createdAt')
                ->get()
                ->map(fn (HrmsPerformanceReview $r): array => [
                    'id' => $r->id,
                    'reviewPeriod' => $r->reviewPeriod,
                    'score' => $r->score,
                    'status' => $r->status,
                    'reviewerName' => trim(($r->reviewer?->firstName ?? '').' '.($r->reviewer?->lastName ?? '')),
                    'reviewedAt' => $r->reviewedAt?->format('Y-m-d'),
                ]);

            $feedback = HrmsPerformanceFeedback::query()
                ->with('giver')
                ->where('employeeId', $selectedId)
                ->orderByDesc('createdAt')
                ->limit(30)
                ->get()
                ->map(fn (HrmsPerformanceFeedback $f): array => [
                    'id' => $f->id,
                    'type' => $f->type,
                    'content' => $f->content,
                    'isAnonymous' => $f->isAnonymous,
                    'givenByName' => $f->isAnonymous ? __('Anonymous') : trim(($f->giver?->firstName ?? '').' '.($f->giver?->lastName ?? '')),
                    'createdAt' => $f->createdAt?->format('Y-m-d'),
                ]);
        }

        $roleFilterOptions = HrmsNavttcRoleLevels::selectOptions();

        return [
            'breadcrumbLabel' => 'Performance',
            'canManageTeam' => $canManageTeam,
            'canManageAll' => $canManageAll,
            'hasHqWideAccess' => $hasHqWideAccess,
            'wingOptions' => $hasHqWideAccess
                ? HrmsPerformanceHierarchy::wingFilterOptions($authEmpId)
                : collect(),
            'sectionOptions' => $hasHqWideAccess && $this->wingFilter
                ? HrmsPerformanceHierarchy::sectionFilterOptions($this->wingFilter)
                : collect(),
            'roleFilterOptions' => $roleFilterOptions,
            'employeeOptions' => $employeeOptions,
            'selectedEmployeeId' => $selectedId,
            'goals' => $goals,
            'reviews' => $reviews,
            'feedback' => $feedback,
            'myPerformanceUrl' => null,
            'activeGoals' => $goals->where('status', 'active')->count(),
        ];
    }
}
