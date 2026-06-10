<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsEmployeeType extends Model
{
    /** Appointment types hidden from create/edit employee forms. */
    private const EXCLUDED_FROM_FORM_CODES = ['dpl'];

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
     * Compact label for dashboard charts (shortens text after " — " so bars do not overflow).
     */
    public function getChartLabelAttribute(): string
    {
        $shortByCode = [
            'regular' => 'Regular',
            'promotion' => 'Promotion',
            'pps' => 'Contract — PPS',
            'spps' => 'Contract — SPPS',
            'short_term_expert' => 'Contract — Short Term',
            'deputation' => 'Deputation',
            'acting_charge' => 'Acting Charge',
            'additional_charge' => 'Additional Charge',
            'current_charge' => 'Current Charge',
            'resource_person' => 'Resource Person',
        ];

        $code = (string) $this->code;
        if (isset($shortByCode[$code])) {
            return $shortByCode[$code];
        }

        $label = $this->formLabel;

        // e.g. "Contract — Project Pay Scale (PPS)" → "Contract — PPS"
        if (preg_match('/^(.+ — ).+ \(([^)]+)\)$/u', $label, $matches)) {
            return $matches[1].$matches[2];
        }

        // e.g. "Contract — Special Professional Pay Scale" → keep prefix, trim suffix words
        if (preg_match('/^(.+ — )(.+)$/u', $label, $matches)) {
            $suffix = trim($matches[2]);
            if (mb_strlen($suffix) > 18) {
                $suffix = mb_substr($suffix, 0, 16).'…';
            }

            return $matches[1].$suffix;
        }

        return $label;
    }

    /**
     * @return array<int, string>
     */
    public static function formSelectOptions(): array
    {
        return static::query()
            ->active()
            ->whereNotIn('code', self::EXCLUDED_FROM_FORM_CODES)
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (self $type): array => [$type->id => $type->formLabel])
            ->all();
    }
}
