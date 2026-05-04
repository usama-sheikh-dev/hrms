<?php

namespace App\Http\Controllers\InstituteRegistration;

use App\Enums\RegistrationRoleCode;
use App\Services\InstituteEvaluationAutoCreateService;
use App\Services\InstituteEvaluationScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ScorePreviewController
{
    public function __invoke(
        InstituteEvaluationAutoCreateService $autoCreateService,
        InstituteEvaluationScoringService $scoringService,
    ): JsonResponse {
        $user = Auth::user();

        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.',
            ], 403);
        }

        try {
            // Ensure system preview evaluation exists for the user.
            $evaluation = $autoCreateService->ensureSystemPreviewEvaluationForUser((int) $user->id);

            if (!$evaluation) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active rubric found. Preview not available.',
                ], 404);
            }

            $previewData = $scoringService->computeAutoObtainedTotals($evaluation);

            // SECURITY: do not expose raw computed payload.
            $computedCriteriaSafe = array_map(function (array $criterion): array {
                $payload = $criterion['computedPayload'] ?? null;
                $reason = null;
                if (is_array($payload)) {
                    $reason = $payload['reason'] ?? $payload['message'] ?? null;
                }

                return [
                    'criterionId' => $criterion['criterionId'] ?? null,
                    'code' => $criterion['code'] ?? null,
                    'title' => $criterion['title'] ?? null,
                    'maxMarks' => (int) ($criterion['maxMarks'] ?? 0),
                    'scoreAwarded' => (int) ($criterion['scoreAwarded'] ?? 0),
                    'reason' => is_string($reason) ? $reason : null,
                ];
            }, $previewData['computedCriteria'] ?? []);

            return response()->json([
                'success' => true,
                'autoObtainedMarks' => (int) ($previewData['autoObtainedMarks'] ?? 0),
                'autoPossibleMarks' => (int) ($previewData['autoPossibleMarks'] ?? 0),
                'computedCriteria' => $computedCriteriaSafe,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error fetching institute score preview', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load score preview. Please try again.',
            ], 500);
        }
    }
}

