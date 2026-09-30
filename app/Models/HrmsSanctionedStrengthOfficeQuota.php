<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsSanctionedStrengthOfficeQuota extends Model
{
    protected $table = 'hrms_sanctioned_strength_office_quotas';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'sanctionedStrengthId',
        'officeLabel',
        'centreId',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'sanctioned',
        'sortOrder',
    ];

    protected function casts(): array
    {
        return [
            'sanctionedStrengthId' => 'integer',
            'centreId' => 'integer',
            'orgHeadId' => 'integer',
            'orgRegionalOfficeId' => 'integer',
            'orgSubOfficeId' => 'integer',
            'sanctioned' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function sanctionedStrength(): BelongsTo
    {
        return $this->belongsTo(HrmsSanctionedStrength::class, 'sanctionedStrengthId');
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(HrmsOffice::class, 'centreId');
    }

    public function orgHead(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'orgHeadId');
    }

    public function orgRegionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'orgRegionalOfficeId');
    }

    public function orgSubOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSubOffice::class, 'orgSubOfficeId');
    }
}
