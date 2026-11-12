<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\HrmsAccessSyncHistory;
use App\Services\Hrms\HrmsAccessAttendanceSyncService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Orchestrator: prepares the parent history and dispatches a Bus::batch of chunk Jobs.
 * Does not seed MySQL itself — chunks do. Parent history stays running until the batch finishes.
 */
class SyncAccessAttendanceJob implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public int $uniqueFor = 1800;

    public function __construct(
        public int $historyId,
    ) {
        $this->onQueue((string) config('hrms_access_sync.queue', 'default'));
    }

    public function uniqueId(): string
    {
        return 'hrms-access-attendance-sync';
    }

    public function handle(HrmsAccessAttendanceSyncService $service): void
    {
        $service->startQueuedSync($this->historyId);
    }

    public function failed(?Throwable $exception): void
    {
        $history = HrmsAccessSyncHistory::query()->find($this->historyId);
        if (! $history || ! $history->isRunning()) {
            return;
        }

        // Only fail the parent if no batch was started (orchestrator crashed early).
        if (filled($history->batchId) && (int) $history->chunkTotal > 0) {
            return;
        }

        $history->status = HrmsAccessSyncHistory::STATUS_FAILED;
        $history->syncedAt = now();
        $history->errorMessage = $exception?->getMessage() ?: __('Access sync orchestration failed.');
        $history->save();
    }
}
