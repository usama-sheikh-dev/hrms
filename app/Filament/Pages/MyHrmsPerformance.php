<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Models\HrmsPerformanceFeedback;
use App\Models\HrmsPerformanceGoal;
use App\Models\HrmsPerformanceReview;
use App\Services\Hrms\HrmsPerformanceService;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsPerformanceAccess;
use App\Support\HrmsPerformanceHierarchy;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class MyHrmsPerformance extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My performance';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = 'hrms/my-performance';

    protected static ?string $slug = 'hrms/my-performance';

    protected string $view = 'filament.pages.my-hrms-performance';

    public string $alertType = '';

    public string $alertMessage = '';

    public string $selfFeedbackContent = '';

    public static function canAccess(): bool
    {
        return false;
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

    public function acknowledgeReview(int $reviewId): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(Auth::user());
        if (! $empId) {
            return;
        }

        try {
            app(HrmsPerformanceService::class)->acknowledgeReview($reviewId, $empId);
            $this->alertType = 'success';
            $this->alertMessage = __('Review acknowledged.');
        } catch (InvalidArgumentException $e) {
            $this->alertType = 'error';
            $this->alertMessage = $e->getMessage();
        }
    }

    public function submitSelfFeedback(): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(Auth::user());
        if (! $empId) {
            return;
        }

        $this->validate([
            'selfFeedbackContent' => ['required', 'string'],
        ]);

        try {
            app(HrmsPerformanceService::class)->submitFeedback([
                'employeeId' => $empId,
                'givenBy' => $empId,
                'type' => 'self',
                'content' => $this->selfFeedbackContent,
                'isAnonymous' => false,
            ], Auth::user());

            $this->selfFeedbackContent = '';
            $this->alertType = 'success';
            $this->alertMessage = __('Self-assessment saved.');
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
        $empId = (int) HrmsLeaveAccess::authEmployeeId(Auth::user());

        $goals = HrmsPerformanceGoal::query()
            ->where('employeeId', $empId)
            ->orderByDesc('createdAt')
            ->get()
            ->map(fn (HrmsPerformanceGoal $g): array => [
                'id' => $g->id,
                'title' => $g->title,
                'description' => $g->description,
                'targetValue' => $g->targetValue,
                'deadline' => $g->deadline?->format('Y-m-d'),
                'status' => $g->status,
            ]);

        $reviews = HrmsPerformanceReview::query()
            ->with('reviewer')
            ->where('employeeId', $empId)
            ->orderByDesc('createdAt')
            ->get()
            ->map(fn (HrmsPerformanceReview $r): array => [
                'id' => $r->id,
                'reviewPeriod' => $r->reviewPeriod,
                'score' => $r->score,
                'comments' => $r->comments,
                'status' => $r->status,
                'reviewerName' => trim(($r->reviewer?->firstName ?? '').' '.($r->reviewer?->lastName ?? '')),
                'reviewedAt' => $r->reviewedAt?->format('Y-m-d'),
                'canAcknowledge' => $r->status === 'submitted',
            ]);

        $feedback = HrmsPerformanceFeedback::query()
            ->with('giver')
            ->where('employeeId', $empId)
            ->where('type', '!=', 'self')
            ->orderByDesc('createdAt')
            ->limit(20)
            ->get()
            ->map(fn (HrmsPerformanceFeedback $f): array => [
                'type' => $f->type,
                'content' => $f->content,
                'givenByName' => $f->isAnonymous ? __('Anonymous') : trim(($f->giver?->firstName ?? '').' '.($f->giver?->lastName ?? '')),
                'createdAt' => $f->createdAt?->format('Y-m-d'),
            ]);

        return [
            'goals' => $goals,
            'reviews' => $reviews,
            'feedback' => $feedback,
            'activeGoals' => $goals->where('status', 'active')->count(),
            'pendingAck' => $reviews->where('canAcknowledge', true)->count(),
            'hrPerformanceUrl' => HrmsPerformance::getUrl(),
            'canManageTeam' => HrmsPerformance::canManageTeam(),
            'hasHqWideAccess' => HrmsPerformanceHierarchy::reviewerHasHqWideAccess(auth()->user()),
        ];
    }
}
