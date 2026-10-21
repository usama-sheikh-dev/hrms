<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasHrmsOfficeId;
use App\Models\Concerns\HasHrmsOrganogramLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgDirector extends Model
{
    use HasHrmsOfficeId;
    use HasHrmsOrganogramLevel;

    protected $table = 'hrms_org_directors';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'wingId',
        'officeId',
        'designationId',
        'departmentId',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'wingId' => 'integer',
            'officeId' => 'integer',
            'designationId' => 'integer',
            'departmentId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function wing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'wingId');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDepartment::class, 'departmentId');
    }

    public function deputyDirectors(): HasMany
    {
        return $this->hasMany(HrmsOrgDeputyDirector::class, 'directorId');
    }

    /**
     * Display name is the linked Department name (no name column on directors).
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
            ->mapWithKeys(fn (self $director): array => [
                (string) $director->id => (string) ($director->name ?: '—'),
            ])
            ->all();
    }
}
