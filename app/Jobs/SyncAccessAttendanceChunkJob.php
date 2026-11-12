<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Hrms\HrmsAccessAttendanceSyncService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * @deprecated Use SyncAccessAttendanceFetchChunkJob. Kept so any older queued payloads still run as fetch-only.
 */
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
        $this->badges = array_values(array_map(
            static fn (mixed $badge): string => trim((string) $badge),
            $badges
        ));
        $this->onQueue((string) config('hrms_access_sync.queue', 'default'));
    }

    public function handle(HrmsAccessAttendanceSyncService $service): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $badges = array_values(array_map(
            static fn (mixed $badge): string => trim((string) $badge),
            $this->badges
        ));

        $service->processFetchChunk(
            $this->historyId,
            $badges,
            $this->fromInclusive,
            $this->toExclusive,
            $this->chunkIndex,
        );
    }
}
