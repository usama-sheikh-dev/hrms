<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsPerformanceFeedback extends Model
{
    protected $table = 'hrms_performance_feedback';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const TYPES = ['manager', 'peer', 'self'];

    protected $fillable = [
        'employeeId',
        'givenBy',
        'type',
        'content',
        'isAnonymous',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'givenBy' => 'integer',
            'isAnonymous' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'givenBy');
    }
}
