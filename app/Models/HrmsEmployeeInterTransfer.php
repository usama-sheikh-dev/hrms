<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeInterTransfer extends Model
{
    protected $table = 'hrms_employee_inter_transfers';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'fromRegionalOfficeId',
        'toRegionalOfficeId',
        'fromDesignationId',
        'toDesignationId',
        'orderNumber',
        'orderDate',
        'effectiveDate',
        'reason',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'fromRegionalOfficeId' => 'integer',
            'toRegionalOfficeId' => 'integer',
            'fromDesignationId' => 'integer',
            'toDesignationId' => 'integer',
            'orderDate' => 'date',
            'effectiveDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function fromRegionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'fromRegionalOfficeId');
    }

    public function toRegionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'toRegionalOfficeId');
    }

    public function fromDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'fromDesignationId');
    }

    public function toDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'toDesignationId');
    }
}
