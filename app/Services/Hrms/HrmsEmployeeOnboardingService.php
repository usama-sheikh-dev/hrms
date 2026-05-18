<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployeeOnboarding;
use App\Models\HrmsOnboardingTask;

final class HrmsEmployeeOnboardingService
{
    /**
     * Inserts pending rows for every default onboarding task (skips duplicates).
     */
    public function createDefaultChecklistForEmployee(int $employeeId): void
    {
        $taskIds = HrmsOnboardingTask::query()
            ->where('isDefault', true)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        if ($taskIds === []) {
            return;
        }

        foreach ($taskIds as $taskId) {
            HrmsEmployeeOnboarding::query()->firstOrCreate(
                [
                    'employeeId' => $employeeId,
                    'taskId' => (int) $taskId,
                ],
                [
                    'status' => 'pending',
                    'completedBy' => null,
                    'completedAt' => null,
                ]
            );
        }
    }
}
