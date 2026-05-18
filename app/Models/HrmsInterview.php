<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsInterview extends Model
{
    protected $table = 'hrms_interviews';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = null;

    /** @var list<string> */
    public const STATUSES = ['scheduled', 'completed', 'cancelled', 'no_show'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'scheduled',
    ];

    protected $fillable = [
        'applicationId',
        'scheduledAt',
        'location',
        'interviewerId',
        'status',
        'feedback',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'applicationId' => 'integer',
            'interviewerId' => 'integer',
            'scheduledAt' => 'datetime',
            'score' => 'integer',
            'createdAt' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(HrmsJobApplication::class, 'applicationId');
    }

    public function interviewer(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'interviewerId');
    }
}
