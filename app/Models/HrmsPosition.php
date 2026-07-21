<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsPosition extends Model
{
    protected $table = 'hrms_positions';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'sourceKey',
        'name',
        'category',
        'projectId',
        'payScaleLabel',
        'allowsTimeScale',
        'sortOrder',
        'status',
        'sourceSheet',
    ];

    protected function casts(): array
    {
        return [
            'projectId' => 'integer',
            'allowsTimeScale' => 'boolean',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsPositionProject::class, 'projectId');
    }

    public function employeeTypes(): BelongsToMany
    {
        return $this->belongsToMany(
            HrmsEmployeeType::class,
            'hrms_position_employee_types',
            'positionId',
            'employeeTypeId',
        );
    }

    public function designations(): HasMany
    {
        return $this->hasMany(HrmsDesignation::class, 'positionId');
    }

    public function postingSlots(): HasMany
    {
        return $this->hasMany(HrmsPostingSlot::class, 'positionId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * @return array<int, string>
     */
    public static function selectOptionsForEmployeeType(
        mixed $employeeTypeId,
        mixed $projectId = null,
    ): array {
        if (! filled($employeeTypeId)) {
            return [];
        }

        return static::query()
            ->active()
            ->whereHas(
                'employeeTypes',
                fn ($query) => $query->where('hrms_employee_types.id', (int) $employeeTypeId),
            )
            ->when(
                filled($projectId),
                fn ($query) => $query->where('projectId', (int) $projectId),
            )
            ->with('project:id,name')
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(function (self $position): array {
                $parts = [$position->name];
                if (filled($position->payScaleLabel)) {
                    $parts[] = $position->payScaleLabel;
                }
                if ($position->project && filled($position->project->name)) {
                    $parts[] = $position->project->name;
                }

                return [(int) $position->id => implode(' — ', $parts)];
            })
            ->all();
    }
}
