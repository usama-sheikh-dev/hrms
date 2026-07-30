<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeEducation extends Model
{
    protected $table = 'hrms_employee_educations';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'qualificationId',
        'degreeName',
        'specialization',
        'technicalQualification',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'qualificationId' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(HrmsQualification::class, 'qualificationId');
    }
}
