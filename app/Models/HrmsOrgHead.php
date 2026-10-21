<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasHrmsOrganogramLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgHead extends Model
{
    use HasHrmsOrganogramLevel;

    protected $table = 'hrms_org_heads';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'designationId',
        'departmentId',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'designationId' => 'integer',
            'departmentId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDepartment::class, 'departmentId');
    }

    public function wings(): HasMany
    {
        return $this->hasMany(HrmsOrgWing::class, 'headId');
    }

    /**
     * Display name is the linked Department name (no name column on heads).
     */
    public function getNameAttribute(): ?string
    {
        if ($this->relationLoaded('department')) {
            $name = $this->department?->name;

            return filled($name) ? (string) $name : null;
        }

        $departmentId = isset($this->attributes['departmentId'])
            ? (int) $this->attributes['departmentId']
            : 0;

        if ($departmentId <= 0) {
            return null;
        }

        $name = HrmsOrgDepartment::query()->whereKey($departmentId)->value('name');

        return filled($name) ? (string) $name : null;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeOrderByDepartmentName(Builder $query, string $direction = 'asc'): Builder
    {
        $dir = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $heads = $query->getModel()->getTable();
        $departments = (new HrmsOrgDepartment)->getTable();

        if (! collect($query->getQuery()->joins ?? [])->contains(fn ($join): bool => ($join->table ?? null) === $departments)) {
            $query->leftJoin($departments, $departments.'.id', '=', $heads.'.departmentId')
                ->select($heads.'.*');
        }

        return $query->orderBy($departments.'.name', $dir)->orderBy($heads.'.id', $dir);
    }

    /**
     * @return array<int|string, string>
     */
    public static function selectOptions(): array
    {
        return static::query()
            ->active()
            ->with('department:id,name')
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get(['id', 'departmentId', 'sortOrder'])
            ->mapWithKeys(fn (self $head): array => [
                (string) $head->id => (string) ($head->name ?: '—'),
            ])
            ->all();
    }
}
