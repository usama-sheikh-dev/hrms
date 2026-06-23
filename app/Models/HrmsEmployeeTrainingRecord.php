<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeTrainingRecord extends Model
{
    protected $table = 'hrms_employee_training_records';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'title',
        'provider',
        'trainingType',
        'startDate',
        'endDate',
        'duration',
        'certificatePath',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'startDate' => 'date',
            'endDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}
