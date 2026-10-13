<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeRegular extends Model
{
    protected $table = 'hrms_employee_regular';
    public static $snakeAttributes = false;
    public const CREATED_AT = 'createdAt';
    public const UPDATED_AT = 'updatedAt';

    protected $fillable = ['employeeId', 'payScaleGrade', 'governmentServiceEntryDate', 'quotaId', 'dateOfRetirement', 'previousDepartmentName', 'previousDesignationWithBps'];

    protected function casts(): array
    {
        return ['employeeId' => 'integer', 'quotaId' => 'integer', 'governmentServiceEntryDate' => 'date', 'dateOfRetirement' => 'date', 'createdAt' => 'datetime', 'updatedAt' => 'datetime'];
    }

    public function employee(): BelongsTo { return $this->belongsTo(HrmsEmployee::class, 'employeeId'); }
    public function quota(): BelongsTo { return $this->belongsTo(HrmsQuota::class, 'quotaId'); }
}
