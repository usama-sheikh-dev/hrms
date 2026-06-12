<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgRegionalOffice extends Model
{
    protected $table = 'hrms_org_regional_offices';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'headId',
        'code',
        'name',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'headId' => 'integer',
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

    public function subOffices(): HasMany
    {
        return $this->hasMany(HrmsOrgSubOffice::class, 'regionalOfficeId');
    }

    public function wings(): HasMany
    {
        return $this->hasMany(HrmsOrgWing::class, 'regionalOfficeId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
