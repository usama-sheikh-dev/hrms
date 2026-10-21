<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasHrmsOfficeId;
use App\Models\Concerns\HasHrmsOrganogramLevel;
use App\Support\HrmsOfficeScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgWing extends Model
{
    use HasHrmsOfficeId;
    use HasHrmsOrganogramLevel;

    protected $table = 'hrms_org_wings';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'headId',
        'regionalOfficeId',
        'subOfficeId',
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
            'headId' => 'integer',
            'regionalOfficeId' => 'integer',
            'subOfficeId' => 'integer',
            'officeId' => 'integer',
            'designationId' => 'integer',
            'departmentId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $wing): void {
            if (! filled($wing->officeId)) {
                $wing->officeId = HrmsOfficeScope::officeIdForScope(HrmsOfficeScope::HEAD_OFFICE);
            }
        });
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'headId');
    }

    public function regionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'regionalOfficeId');
    }

    public function subOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSubOffice::class, 'subOfficeId');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDepartment::class, 'departmentId');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(HrmsOrgDirector::class, 'wingId');
    }

    /**
     * Display name is the linked Department name (no name column on wings).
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
            ->mapWithKeys(fn (self $wing): array => [
                (string) $wing->id => (string) ($wing->name ?: '—'),
            ])
            ->all();
    }
}
