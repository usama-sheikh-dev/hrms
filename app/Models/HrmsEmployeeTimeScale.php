<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeTimeScale extends Model
{
    protected $table = 'hrms_employee_time_scales';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'effectiveDate',
        'designationId',
        'oldPayScaleId',
        'newPayScaleId',
        'remarks',
        'performedBy',
        'performedAt',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'effectiveDate' => 'date',
            'designationId' => 'integer',
            'oldPayScaleId' => 'integer',
            'newPayScaleId' => 'integer',
            'performedBy' => 'integer',
            'performedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function oldPayScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'oldPayScaleId');
    }

    public function newPayScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'newPayScaleId');
    }

    public function performedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performedBy');
    }
}
