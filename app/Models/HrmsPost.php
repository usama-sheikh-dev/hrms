<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsPost extends Model
{
    protected $table = 'hrms_posts';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'postCode',
        'designationId',
        'sanctionedStrengthId',
        'payScaleGrade',
        'centreId',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'sectionId',
        'status',
        'quotaType',
        'sanctionedDate',
    ];

    protected function casts(): array
    {
        return [
            'designationId' => 'integer',
            'sanctionedStrengthId' => 'integer',
            'centreId' => 'integer',
            'orgHeadId' => 'integer',
            'orgRegionalOfficeId' => 'integer',
            'orgSubOfficeId' => 'integer',
            'sectionId' => 'integer',
            'sanctionedDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function sanctionedStrength(): BelongsTo
    {
        return $this->belongsTo(HrmsSanctionedStrength::class, 'sanctionedStrengthId');
    }

    /** Office type (Head / Regional / Sub) — not a physical location. */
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

    /**
     * Legacy: postings no longer store postId (refined schema). Kept empty-safe for callers.
     */
    public function postings(): HasMany
    {
        return $this->hasMany(HrmsEmployeePosting::class, 'designationId', 'id')->whereRaw('1 = 0');
    }

    public function currentPostings(): HasMany
    {
        return $this->postings()->where('isCurrent', true);
    }
}
