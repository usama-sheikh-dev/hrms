<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeExtension extends Model
{
    protected $table = 'hrms_employee_extensions';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'employeeTypeId',
        'extensionFrom',
        'extensionTo',
        'extensionMonths',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'employeeTypeId' => 'integer',
            'extensionFrom' => 'date',
            'extensionTo' => 'date',
            'extensionMonths' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeType::class, 'employeeTypeId');
    }

    /**
     * Real Extension action rows (have extension dates).
     */
    public function isExtensionRecord(): bool
    {
        return filled($this->extensionFrom) || filled($this->extensionTo);
    }

    public function monthsLabel(): ?string
    {
        if (! filled($this->extensionMonths) || (int) $this->extensionMonths <= 0) {
            return null;
        }

        $months = (int) $this->extensionMonths;

        return $months === 1 ? __('1 month') : __(':count months', ['count' => $months]);
    }

    public function employeeTypeLabel(): string
    {
        if ($this->relationLoaded('employeeType') && $this->employeeType) {
            return (string) $this->employeeType->name;
        }

        if (filled($this->employeeTypeId)) {
            $name = HrmsEmployeeType::query()->whereKey($this->employeeTypeId)->value('name');

            return filled($name) ? (string) $name : __('Extension');
        }

        return __('Extension');
    }
}
