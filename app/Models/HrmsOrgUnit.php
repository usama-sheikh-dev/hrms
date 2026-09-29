<?php

namespace App\Models;

use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsOrganogram;
use App\Support\HrmsOrganogramTierBridge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgUnit extends Model
{
    protected $table = 'hrms_org_units';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $attributes = [
        'status' => 'active',
        'sortOrder' => 0,
        'isFixed' => false,
    ];

    protected $fillable = [
        'externalId',
        'level',
        'officeScope',
        'officeId',
        'name',
        'code',
        'parentId',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'parentId' => 'integer',
            'officeId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parentId');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(HrmsOffice::class, 'officeId');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parentId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeLevel($query, string $level)
    {
        return $query->where('level', $level);
    }

    public function delete()
    {
        if (! $this->exists) {
            return null;
        }

        if ($this->status === 'inactive') {
            return true;
        }

        $this->status = 'inactive';

        return $this->save();
    }

    public function hasActiveChildren(): bool
    {
        return $this->children()->where('status', 'active')->exists();
    }

    public function employeePlacementCount(): int
    {
        if (HrmsOrganogram::usesTierTables()) {
            $tierId = HrmsOrganogramTierBridge::tierIdForOrgUnitId((int) $this->id);
            $field = HrmsEmployeeOrgPlacement::FIELD_BY_LEVEL[$this->level] ?? null;

            if (! $tierId || ! $field) {
                return 0;
            }

            return HrmsEmployee::query()
                ->where($field, $tierId)
                ->count();
        }

        if ($this->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            return HrmsEmployee::query()->where('orgRegionalOfficeId', $this->id)->count();
        }

        if ($this->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            return HrmsEmployee::query()->where('orgSubOfficeId', $this->id)->count();
        }

        return HrmsEmployee::query()
            ->where(function ($q) {
                $q->where('orgHeadId', $this->id)
                    ->orWhere('orgWingId', $this->id)
                    ->orWhere('orgSectionId', $this->id)
                    ->orWhere('orgSubSection1Id', $this->id)
                    ->orWhere('orgSubSection2Id', $this->id);
            })
            ->count();
    }

    public function levelLabel(): string
    {
        return HrmsOrganogram::LEVEL_SINGULAR_LABELS[$this->level] ?? $this->level;
    }
}
