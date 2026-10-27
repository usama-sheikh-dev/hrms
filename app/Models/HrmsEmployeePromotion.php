<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeePromotion extends Model
{
    protected $table = 'hrms_employee_promotions';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'promotionDate',
        'oldDesignationId',
        'newDesignationId',
        'oldPayScaleId',
        'newPayScaleId',
        'closedPostingId',
        'closedPostingSnapshot',
        'closedChargesSnapshot',
        'closedExtensionId',
        'closedExtensionSnapshot',
        'performedBy',
        'performedAt',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'promotionDate' => 'date',
            'oldDesignationId' => 'integer',
            'newDesignationId' => 'integer',
            'oldPayScaleId' => 'integer',
            'newPayScaleId' => 'integer',
            'closedPostingId' => 'integer',
            'closedPostingSnapshot' => 'array',
            'closedChargesSnapshot' => 'array',
            'closedExtensionId' => 'integer',
            'closedExtensionSnapshot' => 'array',
            'performedBy' => 'integer',
            'performedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function oldDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'oldDesignationId');
    }

    public function newDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'newDesignationId');
    }

    public function oldPayScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'oldPayScaleId');
    }

    public function newPayScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'newPayScaleId');
    }

    public function closedPosting(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeePosting::class, 'closedPostingId');
    }

    public function closedExtension(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeExtension::class, 'closedExtensionId');
    }

    public function performedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performedBy');
    }
}
