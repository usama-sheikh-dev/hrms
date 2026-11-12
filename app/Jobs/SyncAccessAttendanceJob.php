<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\HrmsAccessSyncHistory;
use App\Services\Hrms\HrmsAccessAttendanceSyncService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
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
        $this->jobLog('info', 'Orchestrator Job handle() entered.', [
            'historyId' => $this->historyId,
        ]);

        $service->startQueuedSync($this->historyId);

        $this->jobLog('info', 'Orchestrator Job handle() completed.', [
            'historyId' => $this->historyId,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->jobLog('error', 'Orchestrator Job failed().', [
            'historyId' => $this->historyId,
            'message' => $exception?->getMessage(),
            'exception' => $exception ? $exception::class : null,
        ]);

        $history = HrmsAccessSyncHistory::query()->find($this->historyId);
        if (! $history || ! $history->isRunning()) {
            return;
        }

        // Only fail the parent if no batch was started (orchestrator crashed early).
        if (filled($history->batchId) && (int) $history->chunkTotal > 0) {
            $this->jobLog('warning', 'Orchestrator failed after batch dispatch — leaving parent for batch finalize.', [
                'historyId' => $this->historyId,
                'batchId' => $history->batchId,
            ]);

            return;
        }

        $history->status = HrmsAccessSyncHistory::STATUS_FAILED;
        $history->phase = HrmsAccessSyncHistory::PHASE_DONE;
        $history->syncedAt = now();
        $history->errorMessage = $exception?->getMessage() ?: __('Access sync orchestration failed.');
        $history->save();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function jobLog(string $level, string $message, array $context = []): void
    {
        $channel = (string) config('hrms_access_sync.log_channel', 'access_sync');
        $payload = array_merge(['component' => 'access_sync', 'job' => self::class], $context);
        $line = '[AccessSync] '.$message;

        try {
            $logger = Log::channel($channel);
        } catch (Throwable) {
            $logger = Log::channel((string) config('logging.default', 'stack'));
        }

        match ($level) {
            'warning' => $logger->warning($line, $payload),
            'error' => $logger->error($line, $payload),
            default => $logger->info($line, $payload),
        };
    }
}
