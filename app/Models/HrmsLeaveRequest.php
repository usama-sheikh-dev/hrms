<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsLeaveRequest extends Model
{
    protected $table = 'hrms_leave_requests';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'leaveTypeId',
        'lfpSubType',
        'lfpOtherDetail',
        'exPakistanPurpose',
        'startDate',
        'endDate',
        'totalDays',
        'reason',
        'status',
        'approvedBy',
        'approvalNote',
        'approvedAt',
        'attachmentFileName',
        'attachmentFilePath',
        'recordedByName',
        'entrySource',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'leaveTypeId' => 'integer',
            'startDate' => 'date',
            'endDate' => 'date',
            'totalDays' => 'integer',
            'approvedBy' => 'integer',
            'approvedAt' => 'datetime',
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

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approvedBy', 'loginId');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
