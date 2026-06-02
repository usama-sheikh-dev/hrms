<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsJobApplication extends Model
{
    protected $table = 'hrms_job_applications';

    public static $snakeAttributes = false;

    const CREATED_AT = 'appliedAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STAGES = ['applied', 'shortlisted', 'interview', 'selected', 'rejected'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stage' => 'applied',
    ];

    protected $fillable = [
        'candidateId',
        'jobId',
        'stage',
        'notes',
        'convertedEmployeeId',
    ];

    protected function casts(): array
    {
        return [
            'candidateId' => 'integer',
            'jobId' => 'integer',
            'convertedEmployeeId' => 'integer',
            'appliedAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(HrmsCandidate::class, 'candidateId');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(HrmsJob::class, 'jobId');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(HrmsInterview::class, 'applicationId');
    }

    public function convertedEmployee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'convertedEmployeeId');
    }
}
