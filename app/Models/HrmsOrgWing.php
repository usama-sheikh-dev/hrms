<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgWing extends Model
{
    protected $table = 'hrms_org_wings';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'headId',
        'code',
        'name',
        'legacyDepartmentId',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'headId' => 'integer',
            'legacyDepartmentId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'headId');
    }

    public function legacyDepartment(): BelongsTo
    {
        return $this->belongsTo(HrmsDepartment::class, 'legacyDepartmentId');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(HrmsOrgSection::class, 'wingId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
