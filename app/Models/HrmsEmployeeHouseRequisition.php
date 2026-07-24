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
        'nameOfEmployee',
        'designation',
        'payScaleGrade',
        'employmentType',
        'remainingPeriodOfDeputationService',
        'typeOfAccommodation',
        'accommodationAllottedBy',
        'allottedAccommodationAddress',
        'standardRentRatePerMonth',
        'paidFromDate',
        'paidToDate',
        'standardRentPaidPeriod',
        'hiringType',
        'nameOfOwner',
        'hiredHouseAddress',
        'periodOfLeaseAgreementYears',
        'startDateOfLeaseAgreement',
        'endDateOfLeaseAgreement',
        'hiringRate',
        'hiringPaidFromDate',
        'hiringPaidToDate',
        'amountPaidForThePeriod',
        'budgetAllocatedForTheFy',
        'reappropriation',
        'expenditure',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'standardRentRatePerMonth' => 'decimal:2',
            'paidFromDate' => 'date',
            'paidToDate' => 'date',
            'periodOfLeaseAgreementYears' => 'integer',
            'startDateOfLeaseAgreement' => 'date',
            'endDateOfLeaseAgreement' => 'date',
            'hiringRate' => 'decimal:2',
            'hiringPaidFromDate' => 'date',
            'hiringPaidToDate' => 'date',
            'amountPaidForThePeriod' => 'decimal:2',
            'budgetAllocatedForTheFy' => 'decimal:2',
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
