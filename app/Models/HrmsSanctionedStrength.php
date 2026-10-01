<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'employeeTypeId',
        'projectId',
        'designationId',
        'sanctioned',
        'contingentSlots',
        'remarks',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeTypeId' => 'integer',
            'projectId' => 'integer',
            'designationId' => 'integer',
            'sanctioned' => 'integer',
            'contingentSlots' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeType::class, 'employeeTypeId');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsProject::class, 'projectId');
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeForEmployeeType(Builder $query, int $employeeTypeId): Builder
    {
        return $query->where('employeeTypeId', $employeeTypeId);
    }

    /**
     * Soft-deactivate (settings catalog pattern).
     */
    public function delete(): ?bool
    {
        if ($this->status === 'inactive') {
            return null;
        }

        $this->status = 'inactive';

        return $this->save();
    }
}
