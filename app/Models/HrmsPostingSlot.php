<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsPostingSlot extends Model
{
    protected $table = 'hrms_posting_slots';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'positionId',
        'sourceDesignation',
        'placeOfPosting',
        'wingStation',
        'section',
        'furtherPostedIn',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'positionId' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(HrmsPosition::class, 'positionId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
