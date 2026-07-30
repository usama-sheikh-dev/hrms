<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgHead extends Model
{
    protected $table = 'hrms_org_heads';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'code',
        'name',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function wings(): HasMany
    {
        return $this->hasMany(HrmsOrgWing::class, 'headId');
    }

    public function regionalOffices(): HasMany
    {
        return $this->hasMany(HrmsOrgRegionalOffice::class, 'headId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
