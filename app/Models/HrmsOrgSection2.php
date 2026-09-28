<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Assistant Director (AD) — organogram tier (formerly section_2). */
class HrmsOrgSection2 extends Model
{
    /** Physical table renamed; class name kept for BC. */
    protected $table = 'hrms_org_assistant_directors';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'section1Id',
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
            'section1Id' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function section1(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSection1::class, 'section1Id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
