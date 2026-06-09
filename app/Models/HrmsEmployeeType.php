<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsEmployeeType extends Model
{
    protected $table = 'hrms_employee_types';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'code',
        'name',
        'sortOrder',
        'status',
        'calculationBasis',
        'retirementAgeYears',
        'durationDays',
        'durationMonths',
        'durationYears',
        'maxExtensionYears',
        'isExtendable',
        'durationLabel',
        'appointmentNotes',
    ];

    protected function casts(): array
    {
        return [
            'sortOrder' => 'integer',
            'retirementAgeYears' => 'integer',
            'durationDays' => 'integer',
            'durationMonths' => 'integer',
            'durationYears' => 'integer',
            'maxExtensionYears' => 'integer',
            'isExtendable' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'employeeTypeId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Label shown in create/edit employee appointment dropdown (no duration suffix).
     */
    public function getFormLabelAttribute(): string
    {
        $name = (string) $this->name;

        return (string) preg_replace(
            '/ — (?:6 months|1 year|5 years)$/u',
            '',
            $name,
        );
    }

    /**
     * @return array<int, string>
     */
    public static function formSelectOptions(): array
    {
        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (self $type): array => [$type->id => $type->formLabel])
            ->all();
    }
}
