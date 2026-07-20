<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeHouseRequisition extends Model
{
    protected $table = 'hrms_employee_house_requisitions';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'designationSnapshot',
        'payScaleSnapshot',
        'employmentTypeSnapshot',
        'remainingServicePeriod',
        'accommodationType',
        'allottedBy',
        'allottedAddress',
        'standardRentRate',
        'paidFrom',
        'paidTo',
        'standardRentPaidPeriod',
        'hiringType',
        'ownerName',
        'hiredAddress',
        'leasePeriodYears',
        'leaseStartDate',
        'leaseEndDate',
        'hiringRate',
        'hiringPaidFrom',
        'hiringPaidTo',
        'amountPaidForPeriod',
        'budgetAllocated',
        'reappropriation',
        'expenditure',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'standardRentRate' => 'decimal:2',
            'paidFrom' => 'date',
            'paidTo' => 'date',
            'leasePeriodYears' => 'integer',
            'leaseStartDate' => 'date',
            'leaseEndDate' => 'date',
            'hiringRate' => 'decimal:2',
            'hiringPaidFrom' => 'date',
            'hiringPaidTo' => 'date',
            'amountPaidForPeriod' => 'decimal:2',
            'budgetAllocated' => 'decimal:2',
            'reappropriation' => 'decimal:2',
            'expenditure' => 'decimal:2',
            'balance' => 'decimal:2',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}
