<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsBudgetReappropriation extends Model
{
    protected $table = 'hrms_budget_reappropriations';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'hrmsBudgetId',
        'amount',
        'startDate',
        'remarks',
        'createdByUserId',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'startDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(HrmsBudget::class, 'hrmsBudgetId');
    }
}
