<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsAttendance extends Model
{
    protected $table = 'hrms_attendance';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'employeeName',
        'employeeTitle',
        'wing',
        'attendanceDate',
        'checkInTime',
        'checkOutTime',
        'totalHours',
        'attendanceTypeId',
        'checkInNote',
        'checkOutNote',
        'markedBy',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'attendanceTypeId' => 'integer',
            'attendanceDate' => 'date',
            'totalHours' => 'decimal:2',
            'markedBy' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function attendanceType(): BelongsTo
    {
        return $this->belongsTo(HrmsAttendanceType::class, 'attendanceTypeId');
    }

    public function markedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'markedBy', 'loginId');
    }

    /** Display label from attendance type (Present / Absent / Late). */
    public function statusLabel(): string
    {
        if ($this->relationLoaded('attendanceType')) {
            return (string) ($this->attendanceType?->name ?? '—');
        }

        return (string) ($this->attendanceType()->value('name') ?? '—');
    }
}
