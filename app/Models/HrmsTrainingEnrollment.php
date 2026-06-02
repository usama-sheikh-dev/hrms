<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsTrainingEnrollment extends Model
{
    protected $table = 'hrms_training_enrollments';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STATUSES = ['assigned', 'in_progress', 'completed', 'dropped'];

    protected $fillable = [
        'trainingId',
        'employeeId',
        'status',
        'completedAt',
    ];

    protected function casts(): array
    {
        return [
            'trainingId' => 'integer',
            'employeeId' => 'integer',
            'completedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(HrmsTrainingProgram::class, 'trainingId');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}
