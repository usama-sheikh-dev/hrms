<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgSection extends Model
{
    /** Physical table renamed to directors; class name kept for BC. */
    protected $table = 'hrms_org_directors';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'wingId',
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
            'wingId' => 'integer',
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

    public function section1Units(): HasMany
    {
        return $this->hasMany(HrmsOrgSection1::class, 'sectionId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
