<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsTrainingProgram extends Model
{
    protected $table = 'hrms_training_programs';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STATUSES = ['active', 'inactive'];

    protected $fillable = [
        'title',
        'provider',
        'description',
        'durationHours',
        'capacity',
        'trainerId',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'durationHours' => 'integer',
            'capacity' => 'integer',
            'trainerId' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'trainerId');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(HrmsTrainingSession::class, 'trainingId')->orderBy('sessionDate')->orderBy('startTime');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(HrmsTrainingEnrollment::class, 'trainingId');
    }

    public function activeEnrollmentCount(): int
    {
        return $this->enrollments()
            ->whereIn('status', ['assigned', 'in_progress', 'completed'])
            ->count();
    }
}
