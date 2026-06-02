<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsPerformanceReview extends Model
{
    protected $table = 'hrms_performance_reviews';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STATUSES = ['draft', 'submitted', 'acknowledged'];

    protected $fillable = [
        'employeeId',
        'reviewerId',
        'reviewPeriod',
        'score',
        'comments',
        'status',
        'reviewedAt',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'reviewerId' => 'integer',
            'score' => 'decimal:2',
            'reviewedAt' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'reviewerId');
    }
}
