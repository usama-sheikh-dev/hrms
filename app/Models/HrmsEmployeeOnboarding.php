<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeOnboarding extends Model
{
    protected $table = 'hrms_employee_onboarding';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected $fillable = [
        'employeeId',
        'taskId',
        'status',
        'completedBy',
        'completedAt',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'taskId' => 'integer',
            'completedBy' => 'integer',
            'completedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(HrmsOnboardingTask::class, 'taskId');
    }

    public function completedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completedBy', 'loginId');
    }
}
