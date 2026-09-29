<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasHrmsOfficeId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Assistant Director (AD) — organogram tier. */
class HrmsOrgAssistantDirector extends Model
{
    use HasHrmsOfficeId;

    protected $table = 'hrms_org_assistant_directors';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'externalId',
        'section1Id',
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
            'section1Id' => 'integer',
            'officeId' => 'integer',
            'sortOrder' => 'integer',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function section1(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDeputyDirector::class, 'section1Id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
