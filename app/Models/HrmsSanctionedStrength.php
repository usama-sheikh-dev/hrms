<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsSanctionedStrength extends Model
{
    protected $table = 'hrms_sanctioned_strengths';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'designationId',
        'bpsLabel',
        'sanctioned',
        'contingentSlots',
        'remarks',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'designationId' => 'integer',
            'sanctioned' => 'integer',
            'contingentSlots' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function officeQuotas(): HasMany
    {
        return $this->hasMany(HrmsSanctionedStrengthOfficeQuota::class, 'sanctionedStrengthId')
            ->orderBy('sortOrder')
            ->orderBy('id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(HrmsPost::class, 'sanctionedStrengthId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
