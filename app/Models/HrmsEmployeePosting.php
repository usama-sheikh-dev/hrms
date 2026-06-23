<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeePosting extends Model
{
    protected $table = 'hrms_employee_postings';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'postId',
        'centreId',
        'sectionId',
        'appointmentModeId',
        'actualPayScaleId',
        'parentOrgId',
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
            'postId' => 'integer',
            'centreId' => 'integer',
            'sectionId' => 'integer',
            'appointmentModeId' => 'integer',
            'actualPayScaleId' => 'integer',
            'parentOrgId' => 'integer',
            'isCurrent' => 'boolean',
            'dateFrom' => 'date',
            'dateTo' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(HrmsPost::class, 'postId');
    }
}
