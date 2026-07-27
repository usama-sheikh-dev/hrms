<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeMedicalReimbursement extends Model
{
    protected $table = 'hrms_employee_medical_reimbursements';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'nameOfEmployee',
        'designation',
        'payScaleGrade',
        'employmentType',
        'reimbursementAmount',
        'dateOfSanction',
        'natureOfTreatment',
        'budgetAllocatedForTheFy',
        'reappropriation',
        'expenditure',
        'balance',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'reimbursementAmount' => 'decimal:2',
            'dateOfSanction' => 'date',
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
