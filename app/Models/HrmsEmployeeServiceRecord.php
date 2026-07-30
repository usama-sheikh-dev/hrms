<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeServiceRecord extends Model
{
    protected $table = 'hrms_employee_service_records';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'sanctionedDesignation',
        'workingAsDesignation',
        'dateFrom',
        'dateTo',
        'isCurrent',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'dateFrom' => 'date',
            'dateTo' => 'date',
            'isCurrent' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}
