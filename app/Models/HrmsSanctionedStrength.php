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
        'serial',
        'postName',
        'designationId',
        'payScaleId',
        'bpsLabel',
        'sanctioned',
        'contingentSlots',
        'remarks',
        'cadreGroup',
        'donor',
        'sortOrder',
        'status',
        'asOf',
    ];

    protected function casts(): array
    {
        return [
            'serial' => 'integer',
            'designationId' => 'integer',
            'payScaleId' => 'integer',
            'sanctioned' => 'integer',
            'contingentSlots' => 'integer',
            'sortOrder' => 'integer',
            'asOf' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function payScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'payScaleId');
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
