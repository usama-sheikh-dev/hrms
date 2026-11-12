<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmsAccessSyncHistory extends Model
{
    protected $table = 'hrms_access_sync_histories';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const STATUS_RUNNING = 'running';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_FAILED = 'failed';

    /** Phase 1: Access → JSON (VPN required). */
    public const PHASE_FETCHING = 'fetching';

    /** Phase 2: JSON → HRMS MySQL (no Access). */
    public const PHASE_SEEDING = 'seeding';

    public const PHASE_DONE = 'done';

    protected $fillable = [
        'syncedAt',
        'syncType',
        'badgeFilterCount',
        'employeeCount',
        'insertedCount',
        'updatedCount',
        'skippedCount',
        'status',
        'phase',
        'errorMessage',
        'payloadJson',
        'triggeredBy',
        'batchId',
        'chunkTotal',
        'chunkCompleted',
        'fetchChunkTotal',
        'fetchChunkCompleted',
        'seedChunkTotal',
        'seedChunkCompleted',
    ];

    protected function casts(): array
    {
        return [
            'syncedAt' => 'datetime',
            'badgeFilterCount' => 'integer',
            'employeeCount' => 'integer',
            'insertedCount' => 'integer',
            'updatedCount' => 'integer',
            'skippedCount' => 'integer',
            'triggeredBy' => 'integer',
            'chunkTotal' => 'integer',
            'chunkCompleted' => 'integer',
            'fetchChunkTotal' => 'integer',
            'fetchChunkCompleted' => 'integer',
            'seedChunkTotal' => 'integer',
            'seedChunkCompleted' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function isRunning(): bool
    {
        return $this->status === self::STATUS_RUNNING;
    }

    public function isFetching(): bool
    {
        return $this->isRunning() && $this->phase === self::PHASE_FETCHING;
    }

    public function isSeeding(): bool
    {
        return $this->isRunning() && $this->phase === self::PHASE_SEEDING;
    }

    /**
     * @return array{
     *     syncedAtLabel: string,
     *     status: string,
     *     statusLabel: string,
     *     syncType: string,
     *     phase: string,
     *     phaseLabel: string,
     *     employeeCount: int,
     *     insertedCount: int,
     *     updatedCount: int,
     *     skippedCount: int,
     *     chunkTotal: int,
     *     chunkCompleted: int,
     *     fetchChunkTotal: int,
     *     fetchChunkCompleted: int,
     *     seedChunkTotal: int,
     *     seedChunkCompleted: int,
     *     progressPercent: int,
     *     errorMessage: string|null
     * }
     */
    public function toUiSummary(): array
    {
        $status = (string) ($this->status ?? '');
        $phase = (string) ($this->phase ?? self::PHASE_FETCHING);

        $statusLabel = match ($status) {
            self::STATUS_SUCCESS => __('Success'),
            self::STATUS_PARTIAL => __('Partial'),
            self::STATUS_FAILED => __('Failed'),
            self::STATUS_RUNNING => __('Running'),
            default => $status !== '' ? ucfirst($status) : '—',
        };

        $phaseLabel = match ($phase) {
            self::PHASE_FETCHING => __('Collecting biometric records'),
            self::PHASE_SEEDING => __('Updating HRMS records'),
            self::PHASE_DONE => __('Done'),
            default => $phase !== '' ? ucfirst($phase) : '—',
        };

        $total = $phase === self::PHASE_SEEDING
            ? (int) ($this->seedChunkTotal ?? 0)
            : (int) ($this->fetchChunkTotal ?? $this->chunkTotal ?? 0);
        $done = $phase === self::PHASE_SEEDING
            ? (int) ($this->seedChunkCompleted ?? 0)
            : (int) ($this->fetchChunkCompleted ?? $this->chunkCompleted ?? 0);

        $percent = $total > 0 ? (int) min(100, max(0, (int) round(($done / $total) * 100))) : 0;

        $when = $this->syncedAt ?? $this->createdAt;

        return [
            'syncedAtLabel' => $when ? $when->timezone(config('app.timezone'))->format('d M Y, h:i A') : '—',
            'status' => $status,
            'statusLabel' => $statusLabel,
            'syncType' => (string) ($this->syncType ?? ''),
            'phase' => $phase,
            'phaseLabel' => $phaseLabel,
            'employeeCount' => (int) ($this->employeeCount ?? 0),
            'insertedCount' => (int) ($this->insertedCount ?? 0),
            'updatedCount' => (int) ($this->updatedCount ?? 0),
            'skippedCount' => (int) ($this->skippedCount ?? 0),
            'chunkTotal' => $total,
            'chunkCompleted' => $done,
            'fetchChunkTotal' => (int) ($this->fetchChunkTotal ?? 0),
            'fetchChunkCompleted' => (int) ($this->fetchChunkCompleted ?? 0),
            'seedChunkTotal' => (int) ($this->seedChunkTotal ?? 0),
            'seedChunkCompleted' => (int) ($this->seedChunkCompleted ?? 0),
            'progressPercent' => $percent,
            'errorMessage' => filled($this->errorMessage) ? (string) $this->errorMessage : null,
        ];
    }
}
