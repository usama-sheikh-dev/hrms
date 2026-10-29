<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeContractSpps extends Model
{
    protected $table = 'hrms_employee_contract_spps';
    public static $snakeAttributes = false;
    public const CREATED_AT = 'createdAt';
    public const UPDATED_AT = 'updatedAt';

    protected $fillable = ['employeeId', 'projectId', 'initialContractPeriodMonths', 'contractInitialExpiryDate'];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'projectId' => 'integer',
            'initialContractPeriodMonths' => 'integer',
            'contractInitialExpiryDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsProject::class, 'projectId');
    }
}
