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

    protected $fillable = [
        'syncedAt',
        'syncType',
        'badgeFilterCount',
        'employeeCount',
        'insertedCount',
        'updatedCount',
        'skippedCount',
        'status',
        'errorMessage',
        'payloadJson',
        'triggeredBy',
        'batchId',
        'chunkTotal',
        'chunkCompleted',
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
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function isRunning(): bool
    {
        return $this->status === self::STATUS_RUNNING;
    }

    /**
     * @return array{
     *     syncedAtLabel: string,
     *     status: string,
     *     statusLabel: string,
     *     syncType: string,
     *     employeeCount: int,
     *     insertedCount: int,
     *     updatedCount: int,
     *     skippedCount: int,
     *     chunkTotal: int,
     *     chunkCompleted: int,
     *     errorMessage: string|null
     * }
     */
    public function toUiSummary(): array
    {
        $status = (string) ($this->status ?? '');

        $statusLabel = match ($status) {
            self::STATUS_SUCCESS => __('Success'),
            self::STATUS_PARTIAL => __('Partial'),
            self::STATUS_FAILED => __('Failed'),
            self::STATUS_RUNNING => __('Running'),
            default => $status !== '' ? ucfirst($status) : '—',
        };

        $when = $this->syncedAt ?? $this->createdAt;

        return [
            'syncedAtLabel' => $when ? $when->timezone(config('app.timezone'))->format('d M Y, h:i A') : '—',
            'status' => $status,
            'statusLabel' => $statusLabel,
            'syncType' => (string) ($this->syncType ?? ''),
            'employeeCount' => (int) ($this->employeeCount ?? 0),
            'insertedCount' => (int) ($this->insertedCount ?? 0),
            'updatedCount' => (int) ($this->updatedCount ?? 0),
            'skippedCount' => (int) ($this->skippedCount ?? 0),
            'chunkTotal' => (int) ($this->chunkTotal ?? 0),
            'chunkCompleted' => (int) ($this->chunkCompleted ?? 0),
            'errorMessage' => filled($this->errorMessage) ? (string) $this->errorMessage : null,
        ];
    }
}
