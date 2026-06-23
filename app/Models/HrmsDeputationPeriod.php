<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsDeputationPeriod extends Model
{
    protected $table = 'hrms_deputation_periods';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'direction',
        'parentOrgId',
        'borrowingOrgId',
        'positionAtDeparture',
        'initialPeriodFrom',
        'initialPeriodTo',
        'extendedPeriodFrom',
        'extendedPeriodTo',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'parentOrgId' => 'integer',
            'borrowingOrgId' => 'integer',
            'initialPeriodFrom' => 'date',
            'initialPeriodTo' => 'date',
            'extendedPeriodFrom' => 'date',
            'extendedPeriodTo' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}
