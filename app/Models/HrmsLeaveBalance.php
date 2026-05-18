<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsLeaveBalance extends Model
{
    protected $table = 'hrms_leave_balances';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'leaveTypeId',
        'year',
        'totalDays',
        'usedDays',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'leaveTypeId' => 'integer',
            'year' => 'integer',
            'totalDays' => 'integer',
            'usedDays' => 'integer',
            'remainingDays' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(HrmsLeaveType::class, 'leaveTypeId');
    }
}
