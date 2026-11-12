<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Hrms\HrmsAccessAttendanceSyncService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Phase 2: seed HRMS from history JSON only (no Access / VPN).
 */
class SyncAccessAttendanceSeedChunkJob implements ShouldQueue
{
    use Batchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    /**
     * @param  list<string>  $badges
     */
    public function __construct(
        public int $historyId,
        public array $badges,
        public int $chunkIndex,
    ) {
        $this->badges = array_values(array_map(
            static fn (mixed $badge): string => trim((string) $badge),
            $badges
        ));
        $this->onQueue((string) config('hrms_access_sync.queue', 'default'));
    }

    public function handle(HrmsAccessAttendanceSyncService $service): void
    {
        if ($this->batch()?->cancelled()) {
            $this->jobLog('warning', 'Seed chunk skipped — batch cancelled.', [
                'historyId' => $this->historyId,
                'chunkIndex' => $this->chunkIndex,
            ]);

            return;
        }

        $badges = array_values(array_map(
            static fn (mixed $badge): string => trim((string) $badge),
            $this->badges
        ));

        $this->jobLog('info', 'Seed chunk Job entered.', [
            'historyId' => $this->historyId,
            'chunkIndex' => $this->chunkIndex,
            'badgeCount' => count($badges),
            'batchId' => $this->batch()?->id,
        ]);

        $service->processSeedChunk(
            $this->historyId,
            $badges,
            $this->chunkIndex,
        );
    }

    public function failed(?Throwable $exception): void
    {
        $this->jobLog('error', 'Seed chunk Job failed().', [
            'historyId' => $this->historyId,
            'chunkIndex' => $this->chunkIndex,
            'message' => $exception?->getMessage(),
            'exception' => $exception ? $exception::class : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function jobLog(string $level, string $message, array $context = []): void
    {
        $channel = (string) config('hrms_access_sync.log_channel', 'access_sync');
        $payload = array_merge(['component' => 'access_sync', 'job' => self::class, 'phase' => 'seeding'], $context);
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
