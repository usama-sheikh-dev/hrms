<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsPerformanceFeedback;
use App\Models\HrmsPerformanceGoal;
use App\Models\HrmsPerformanceReview;
use App\Models\User;
use App\Support\HrmsPerformanceAccess;
use App\Support\HrmsPerformanceHierarchy;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class HrmsPerformanceService
{
    /**
     * @param  array{employeeId: int, title: string, description?: ?string, targetValue?: ?string, deadline?: ?string, createdBy?: ?int}  $data
     */
    public function createGoal(array $data, ?User $actor): HrmsPerformanceGoal
    {
        $employeeId = (int) $data['employeeId'];
        $this->assertCanManage($actor, $employeeId);

        return HrmsPerformanceGoal::query()->create([
            'employeeId' => $employeeId,
            'title' => trim($data['title']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'targetValue' => filled($data['targetValue'] ?? null) ? trim((string) $data['targetValue']) : null,
            'deadline' => filled($data['deadline'] ?? null) ? $data['deadline'] : null,
            'status' => 'active',
            'createdBy' => $actor?->getAuthIdentifier(),
        ])->load('employee');
    }

    public function updateGoalStatus(int $goalId, string $status, ?User $actor): HrmsPerformanceGoal
    {
        if (! in_array($status, HrmsPerformanceGoal::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid goal status.');
        }

        /** @var HrmsPerformanceGoal $goal */
        $goal = HrmsPerformanceGoal::query()->findOrFail($goalId);
        $this->assertCanManage($actor, (int) $goal->employeeId);

        $goal->status = $status;
        $goal->save();

        return $goal->fresh(['employee']);
    }

    /**
     * @param  array{employeeId: int, reviewerId: int, reviewPeriod: string, score?: ?float, comments?: ?string, reviewedAt?: ?string}  $data
     */
    public function createReview(array $data, ?User $actor): HrmsPerformanceReview
    {
        $employeeId = (int) $data['employeeId'];
        $reviewerId = (int) $data['reviewerId'];

        $this->assertCanManage($actor, $employeeId);
        if (! HrmsPerformanceHierarchy::canManageEmployee($reviewerId, $employeeId) && ! HrmsPerformanceAccess::canManageAll($actor)) {
            throw new InvalidArgumentException('This reviewer cannot submit a review for the selected employee.');
        }

        return HrmsPerformanceReview::query()->create([
            'employeeId' => $employeeId,
            'reviewerId' => $reviewerId,
            'reviewPeriod' => trim($data['reviewPeriod']),
            'score' => isset($data['score']) && $data['score'] !== '' ? round((float) $data['score'], 2) : null,
            'comments' => filled($data['comments'] ?? null) ? trim((string) $data['comments']) : null,
            'status' => 'draft',
            'reviewedAt' => filled($data['reviewedAt'] ?? null) ? $data['reviewedAt'] : null,
        ])->load(['employee', 'reviewer']);
    }

    public function submitReview(int $reviewId, ?User $actor): HrmsPerformanceReview
    {
        return DB::transaction(function () use ($reviewId, $actor): HrmsPerformanceReview {
            /** @var HrmsPerformanceReview $review */
            $review = HrmsPerformanceReview::query()->lockForUpdate()->findOrFail($reviewId);

            if ($review->status !== 'draft') {
                throw new InvalidArgumentException('Only draft reviews can be submitted.');
            }

            $this->assertCanManage($actor, (int) $review->employeeId);

            $review->status = 'submitted';
            $review->reviewedAt = $review->reviewedAt ?? now()->toDateString();
            $review->save();

            return $review->fresh(['employee', 'reviewer']);
        });
    }

    public function acknowledgeReview(int $reviewId, int $employeeId): HrmsPerformanceReview
    {
        /** @var HrmsPerformanceReview $review */
        $review = HrmsPerformanceReview::query()->findOrFail($reviewId);

        if ((int) $review->employeeId !== $employeeId) {
            throw new InvalidArgumentException('You can only acknowledge your own reviews.');
        }

        if ($review->status !== 'submitted') {
            throw new InvalidArgumentException('Only submitted reviews can be acknowledged.');
        }

        $review->status = 'acknowledged';
        $review->save();

        return $review->fresh(['reviewer']);
    }

    /**
     * @param  array{employeeId: int, givenBy: int, type: string, content: string, isAnonymous?: bool}  $data
     */
    public function submitFeedback(array $data, ?User $actor): HrmsPerformanceFeedback
    {
        $employeeId = (int) $data['employeeId'];
        $givenBy = (int) $data['givenBy'];
        $type = $data['type'];

        if (! in_array($type, HrmsPerformanceFeedback::TYPES, true)) {
            throw new InvalidArgumentException('Invalid feedback type.');
        }

        if ($type === 'self' && $employeeId !== $givenBy) {
            throw new InvalidArgumentException('Self feedback must be for yourself.');
        }

        if ($type === 'self' && ! HrmsPerformanceAccess::canAccessTeamPerformance($actor)) {
            throw new InvalidArgumentException('Performance self-assessment is not available.');
        }

        if ($type === 'manager' && ! HrmsPerformanceHierarchy::canManageEmployee($givenBy, $employeeId) && ! HrmsPerformanceAccess::canManageAll($actor)) {
            throw new InvalidArgumentException('You can only give manager feedback to your subordinates.');
        }

        if ($type === 'peer' && $givenBy === $employeeId) {
            throw new InvalidArgumentException('Peer feedback cannot be for yourself.');
        }

        return HrmsPerformanceFeedback::query()->create([
            'employeeId' => $employeeId,
            'givenBy' => $givenBy,
            'type' => $type,
            'content' => trim($data['content']),
            'isAnonymous' => (bool) ($data['isAnonymous'] ?? false),
        ])->load(['employee', 'giver']);
    }

    private function assertCanManage(?User $actor, int $employeeId): void
    {
        if (! HrmsPerformanceAccess::canManageEmployee($actor, $employeeId)) {
            throw new InvalidArgumentException('You are not allowed to manage performance for this employee.');
        }
    }
}
