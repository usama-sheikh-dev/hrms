<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsPerformanceGoal extends Model
{
    protected $table = 'hrms_performance_goals';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STATUSES = ['active', 'achieved', 'missed', 'cancelled'];

    protected $fillable = [
        'employeeId',
        'title',
        'description',
        'targetValue',
        'deadline',
        'status',
        'createdBy',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'createdBy' => 'integer',
            'deadline' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'createdBy');
    }
}
