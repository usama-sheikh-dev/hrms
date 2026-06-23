<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsLeaveType extends Model
{
    protected $table = 'hrms_leave_types';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'name',
        'code',
        'sortOrder',
        'maxDays',
        'isPaid',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sortOrder' => 'integer',
            'maxDays' => 'integer',
            'isPaid' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(HrmsLeaveBalance::class, 'leaveTypeId');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(HrmsLeaveRequest::class, 'leaveTypeId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
