<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasHrmsOfficeId;
use App\Support\HrmsOfficeScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgWing extends Model
{
    use HasHrmsOfficeId;

    protected $table = 'hrms_org_wings';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'headId',
        'regionalOfficeId',
        'subOfficeId',
        'officeId',
        'name',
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

    public function sections(): HasMany
    {
        return $this->hasMany(HrmsOrgDirector::class, 'wingId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
