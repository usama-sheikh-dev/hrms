<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeDeputationIn extends Model
{
    protected $table = 'hrms_employee_deputation_in';
    public static $snakeAttributes = false;
    public const CREATED_AT = 'createdAt';
    public const UPDATED_AT = 'updatedAt';

    protected $fillable = ['employeeId', 'parentOffice', 'parentOfficeDesignation', 'parentOfficePayScale', 'occupationalGroupCtp', 'governmentServiceEntryDate', 'dateOfRetirement', 'initialDeputationPeriodMonths', 'deputationCompletionDate', 'payScaleInNavttc', 'firstTimePostingInNavttc', 'deputationTermNumber', 'deputationFileNo', 'extensionFurtherPeriodYears', 'extendedWithEffectFrom', 'dateOfExpiryOfDeputation'];

    protected function casts(): array
    {
        return ['employeeId' => 'integer', 'initialDeputationPeriodMonths' => 'integer', 'extensionFurtherPeriodYears' => 'integer', 'governmentServiceEntryDate' => 'date', 'dateOfRetirement' => 'date', 'deputationCompletionDate' => 'date', 'extendedWithEffectFrom' => 'date', 'dateOfExpiryOfDeputation' => 'date', 'createdAt' => 'datetime', 'updatedAt' => 'datetime'];
    }

    public function employee(): BelongsTo { return $this->belongsTo(HrmsEmployee::class, 'employeeId'); }
}
