<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsPositionProject extends Model
{
    protected $table = 'hrms_position_projects';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'code',
        'name',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function positions(): HasMany
    {
        return $this->hasMany(HrmsPosition::class, 'projectId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
