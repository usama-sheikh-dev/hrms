<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsBudget extends Model
{
    protected $table = 'hrms_budgets';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const CATEGORY_MEDICAL = 'medical';

    public const CATEGORY_HOUSE = 'house';

    protected $fillable = [
        'category',
        'startDate',
        'endDate',
        'amount',
        'isActive',
    ];

    protected function casts(): array
    {
        return [
            'startDate' => 'date',
            'endDate' => 'date',
            'amount' => 'decimal:2',
            'isActive' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function reappropriations(): HasMany
    {
        return $this->hasMany(HrmsBudgetReappropriation::class, 'hrmsBudgetId');
    }
}
