<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeEducationTechnicalQualification extends Model
{
    protected $table = 'hrms_employee_education_technical_qualifications';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'educationId',
        'name',
        'sortOrder',
    ];

    protected function casts(): array
    {
        return [
            'educationId' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function education(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeEducation::class, 'educationId');
    }
}
