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

class SyncAccessAttendanceChunkJob implements ShouldQueue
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
        public ?string $fromInclusive,
        public ?string $toExclusive,
        public int $chunkIndex,
    ) {
        // Keep badges as strings so queue JSON round-trip does not rely on int→string callers only.
        $this->badges = array_values(array_map(
            static fn (mixed $badge): string => trim((string) $badge),
            $badges
        ));
        $this->onQueue((string) config('hrms_access_sync.queue', 'default'));
    }

    public function handle(HrmsAccessAttendanceSyncService $service): void
    {
        if ($this->batch()?->cancelled()) {
            $this->jobLog('warning', 'Chunk Job skipped — batch cancelled.', [
                'historyId' => $this->historyId,
                'chunkIndex' => $this->chunkIndex,
            ]);

            return;
        }

        $badges = array_values(array_map(
            static fn (mixed $badge): string => trim((string) $badge),
            $this->badges
        ));

        $this->jobLog('info', 'Chunk Job handle() entered.', [
            'historyId' => $this->historyId,
            'chunkIndex' => $this->chunkIndex,
            'badgeCount' => count($badges),
            'fromInclusive' => $this->fromInclusive,
            'toExclusive' => $this->toExclusive,
            'batchId' => $this->batch()?->id,
        ]);

        $service->processChunk(
            $this->historyId,
            $badges,
            $this->fromInclusive,
            $this->toExclusive,
            $this->chunkIndex,
        );
    }

    public function failed(?Throwable $exception): void
    {
        $this->jobLog('error', 'Chunk Job failed().', [
            'historyId' => $this->historyId,
            'chunkIndex' => $this->chunkIndex,
            'fromInclusive' => $this->fromInclusive,
            'toExclusive' => $this->toExclusive,
            'message' => $exception?->getMessage(),
            'exception' => $exception ? $exception::class : null,
            'batchId' => $this->batch()?->id,
        ]);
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
