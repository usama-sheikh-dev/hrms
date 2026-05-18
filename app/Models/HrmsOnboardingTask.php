<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOnboardingTask extends Model
{
    protected $table = 'hrms_onboarding_tasks';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'isDefault' => true,
    ];

    protected $fillable = [
        'name',
        'isDefault',
    ];

    protected function casts(): array
    {
        return [
            'isDefault' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employeeRows(): HasMany
    {
        return $this->hasMany(HrmsEmployeeOnboarding::class, 'taskId');
    }

    public function scopeDefaultTasks($query)
    {
        return $query->where('isDefault', true);
    }
}
