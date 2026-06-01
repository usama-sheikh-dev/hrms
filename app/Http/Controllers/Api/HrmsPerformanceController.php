<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HrmsPerformanceFeedback;
use App\Models\HrmsPerformanceGoal;
use App\Models\HrmsPerformanceReview;
use App\Services\Hrms\HrmsPerformanceService;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsPerformanceAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class HrmsPerformanceController extends Controller
{
    public function __construct(
        private readonly HrmsPerformanceService $service,
    ) {}

    public function listGoals(Request $request): JsonResponse
    {
        abort_unless(HrmsPerformanceAccess::canAccessTeamPerformance($request->user()), 403);

        $employeeId = (int) $request->query('employee_id', 0);
        if ($employeeId < 1) {
            return response()->json(['message' => 'employee_id is required.'], 422);
        }

        abort_unless(HrmsPerformanceAccess::canViewEmployee($request->user(), $employeeId), 403);

        $goals = HrmsPerformanceGoal::query()
            ->where('employeeId', $employeeId)
            ->orderByDesc('createdAt')
            ->get();

        return response()->json(['data' => $goals]);
    }

    public function storeGoal(Request $request): JsonResponse
    {
        abort_unless(HrmsPerformanceAccess::canAccessTeamPerformance($request->user()), 403);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:hrms_employees,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'target_value' => ['nullable', 'string', 'max:100'],
            'deadline' => ['nullable', 'date'],
        ]);

        try {
            $goal = $this->service->createGoal([
                'employeeId' => (int) $validated['employee_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'targetValue' => $validated['target_value'] ?? null,
                'deadline' => $validated['deadline'] ?? null,
            ], $request->user());

            return response()->json(['data' => $goal], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function updateGoalStatus(Request $request, int $id): JsonResponse
    {
        abort_unless(HrmsPerformanceAccess::canAccessTeamPerformance($request->user()), 403);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,achieved,missed,cancelled'],
        ]);

        try {
            $goal = $this->service->updateGoalStatus($id, $validated['status'], $request->user());

            return response()->json(['data' => $goal]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function listReviews(Request $request): JsonResponse
    {
        abort_unless(HrmsPerformanceAccess::canAccessTeamPerformance($request->user()), 403);

        $employeeId = (int) $request->query('employee_id', 0);
        if ($employeeId < 1) {
            return response()->json(['message' => 'employee_id is required.'], 422);
        }

        abort_unless(HrmsPerformanceAccess::canViewEmployee($request->user(), $employeeId), 403);

        $reviews = HrmsPerformanceReview::query()
            ->with(['reviewer'])
            ->where('employeeId', $employeeId)
            ->orderByDesc('createdAt')
            ->get();

        return response()->json(['data' => $reviews]);
    }

    public function storeReview(Request $request): JsonResponse
    {
        abort_unless(HrmsPerformanceAccess::canAccessTeamPerformance($request->user()), 403);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:hrms_employees,id'],
            'review_period' => ['required', 'string', 'max:50'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'comments' => ['nullable', 'string'],
            'reviewed_at' => ['nullable', 'date'],
        ]);

        $reviewerId = (int) (HrmsLeaveAccess::authEmployeeId($request->user()) ?? 0);
        if ($reviewerId < 1) {
            return response()->json(['message' => 'No employee profile linked to your account.'], 422);
        }

        try {
            $review = $this->service->createReview([
                'employeeId' => (int) $validated['employee_id'],
                'reviewerId' => $reviewerId,
                'reviewPeriod' => $validated['review_period'],
                'score' => $validated['score'] ?? null,
                'comments' => $validated['comments'] ?? null,
                'reviewedAt' => $validated['reviewed_at'] ?? null,
            ], $request->user());

            return response()->json(['data' => $review], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function submitReview(Request $request, int $id): JsonResponse
    {
        abort_unless(HrmsPerformanceAccess::canAccessTeamPerformance($request->user()), 403);

        try {
            $review = $this->service->submitReview($id, $request->user());

            return response()->json(['data' => $review]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function storeFeedback(Request $request): JsonResponse
    {
        abort_unless(HrmsPerformanceAccess::canAccessTeamPerformance($request->user()), 403);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:hrms_employees,id'],
            'type' => ['required', 'string', 'in:manager,peer,self'],
            'content' => ['required', 'string'],
            'is_anonymous' => ['sometimes', 'boolean'],
        ]);

        $givenBy = (int) (HrmsLeaveAccess::authEmployeeId($request->user()) ?? 0);
        if ($givenBy < 1) {
            return response()->json(['message' => 'No employee profile linked to your account.'], 422);
        }

        try {
            $feedback = $this->service->submitFeedback([
                'employeeId' => (int) $validated['employee_id'],
                'givenBy' => $givenBy,
                'type' => $validated['type'],
                'content' => $validated['content'],
                'isAnonymous' => (bool) ($validated['is_anonymous'] ?? false),
            ], $request->user());

            return response()->json(['data' => $feedback], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
