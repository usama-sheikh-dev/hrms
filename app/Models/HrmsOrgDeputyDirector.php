<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasHrmsOfficeId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Deputy Director (DD) — organogram tier. */
class HrmsOrgDeputyDirector extends Model
{
    use HasHrmsOfficeId;

    protected $table = 'hrms_org_deputy_directors';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'sectionId',
        'code',
        'name',
        'officeId',
        'sortOrder',
        'isFixed',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sectionId' => 'integer',
            'officeId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDirector::class, 'sectionId');
    }

    public function section2Units(): HasMany
    {
        return $this->hasMany(HrmsOrgAssistantDirector::class, 'section1Id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
