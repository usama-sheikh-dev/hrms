<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeDisciplinaryAction extends Model
{
    protected $table = 'hrms_employee_disciplinary_actions';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'actionType',
        'incidentDate',
        'actionDate',
        'orderReference',
        'authority',
        'severity',
        'description',
        'status',
        'remarks',
        'documentPath',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'incidentDate' => 'date',
            'actionDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}
