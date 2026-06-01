<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsTrainingSession extends Model
{
    protected $table = 'hrms_training_sessions';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STATUSES = ['scheduled', 'completed', 'cancelled'];

    protected $fillable = [
        'trainingId',
        'sessionDate',
        'startTime',
        'endTime',
        'location',
        'trainerId',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'trainingId' => 'integer',
            'trainerId' => 'integer',
            'sessionDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(HrmsTrainingProgram::class, 'trainingId');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'trainerId');
    }

    public function formattedTimeRange(): string
    {
        $start = is_string($this->startTime) ? substr($this->startTime, 0, 5) : $this->startTime?->format('H:i');
        $end = is_string($this->endTime) ? substr($this->endTime, 0, 5) : $this->endTime?->format('H:i');

        return trim(($start ?? '').' – '.($end ?? ''));
    }
}
