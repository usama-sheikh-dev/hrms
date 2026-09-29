<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasHrmsOfficeId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgDirector extends Model
{
    use HasHrmsOfficeId;

    protected $table = 'hrms_org_directors';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'wingId',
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
            'wingId' => 'integer',
            'officeId' => 'integer',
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
        return $this->hasMany(HrmsOrgDeputyDirector::class, 'sectionId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
