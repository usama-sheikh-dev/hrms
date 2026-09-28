<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Deputy Director (DD) — organogram tier (formerly section_1). */
class HrmsOrgSection1 extends Model
{
    /** Physical table renamed; class name kept for BC. */
    protected $table = 'hrms_org_deputy_directors';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'sectionId',
        'code',
        'name',
        'officeScope',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sectionId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSection::class, 'sectionId');
    }

    public function section2Units(): HasMany
    {
        return $this->hasMany(HrmsOrgSection2::class, 'section1Id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
