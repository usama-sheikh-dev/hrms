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
        'payScaleId',
        'centreId',
        'sectionId',
        'status',
        'quotaType',
        'sanctionedDate',
    ];

    protected function casts(): array
    {
        return [
            'designationId' => 'integer',
            'payScaleId' => 'integer',
            'centreId' => 'integer',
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

    public function postings(): HasMany
    {
        return $this->hasMany(HrmsEmployeePosting::class, 'postId');
    }

    public function currentPostings(): HasMany
    {
        return $this->postings()->where('isCurrent', true);
    }
}
