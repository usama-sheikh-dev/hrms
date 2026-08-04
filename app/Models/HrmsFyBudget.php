<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmsFyBudget extends Model
{
    protected $table = 'hrms_fy_budgets';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const CATEGORY_MEDICAL = 'medical';

    public const CATEGORY_HOUSE = 'house';

    protected $fillable = [
        'category',
        'fyKey',
        'fyStartDate',
        'fyEndDate',
        'effectiveFrom',
        'budgetAllocatedForTheFy',
        'reappropriation',
        'isActive',
    ];

    protected function casts(): array
    {
        return [
            'fyStartDate' => 'date',
            'fyEndDate' => 'date',
            'effectiveFrom' => 'date',
            'budgetAllocatedForTheFy' => 'decimal:2',
            'reappropriation' => 'decimal:2',
            'isActive' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }
}
