<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsAppointmentTypeCatalog;
use App\Support\HrmsEmployeeAppointmentTerms;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsEmployeeType extends Model
{
    /** @var list<string> Legacy codes removed from the system (never listed or offered in forms). */
    public const REMOVED_CODES = ['dpl'];

    protected $table = 'hrms_employee_types';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'code',
        'name',
        'category',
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
     * Exclude legacy types purged from admin UI and employee forms.
     */
    public function scopeListed($query)
    {
        return $query->whereNotIn('code', self::REMOVED_CODES);
    }

    public function categoryLabel(): string
    {
        if (filled($this->category)) {
            return (string) $this->category;
        }

        return HrmsAppointmentTypeCatalog::categoryForCode($this->code);
    }

    public function isCanonical(): bool
    {
        return HrmsAppointmentTypeCatalog::isCanonical($this->code);
    }

    /**
     * Appointment types are deactivated, not removed, when deleted from admin.
     */
    public function delete()
    {
        if (! $this->exists) {
            return null;
        }

        if ($this->status === 'inactive') {
            return true;
        }

        $this->status = 'inactive';

        return $this->save();
    }

    public function employeesCount(): int
    {
        return $this->employees()->count();
    }

    public function calculationBasisLabel(): string
    {
        return match ($this->calculationBasis) {
            HrmsEmployeeAppointmentTerms::BASIS_DOB_RETIREMENT_AGE => __('Till retirement age (DOB)'),
            HrmsEmployeeAppointmentTerms::BASIS_JOINING_DURATION => __('Fixed term (joining date)'),
            default => __('Custom'),
        };
    }

    public function termSummary(): string
    {
        if ($this->calculationBasis === HrmsEmployeeAppointmentTerms::BASIS_DOB_RETIREMENT_AGE) {
            return $this->retirementAgeYears
                ? sprintf(__('Till age %d'), (int) $this->retirementAgeYears)
                : (string) ($this->durationLabel ?: '—');
        }

        if (filled($this->durationLabel)) {
            return (string) $this->durationLabel;
        }

        $parts = [];
        if ($this->durationYears) {
            $parts[] = $this->durationYears.' yr';
        }
        if ($this->durationMonths) {
            $parts[] = $this->durationMonths.' mo';
        }
        if ($this->durationDays) {
            $parts[] = $this->durationDays.' d';
        }

        if ($parts === []) {
            return '—';
        }

        $summary = implode(', ', $parts);

        if ($this->isExtendable) {
            $summary .= $this->maxExtensionYears
                ? sprintf(' (%s %d yr)', __('ext. up to'), (int) $this->maxExtensionYears)
                : ' ('.__('extendable').')';
        }

        return $summary;
    }

    /**
     * Label shown in create/edit employee appointment dropdown (no duration suffix).
     */
    public function getFormLabelAttribute(): string
    {
        return (string) $this->name;
    }

    /**
     * Compact label for dashboard charts (shortens text after " — " so bars do not overflow).
     */
    public function getChartLabelAttribute(): string
    {
        $shortByCode = [
            'regular' => 'Regular',
            'promotion' => 'Promotion',
            'pps_6_months' => 'PPS — 6 mo',
            'pps_1_year' => 'PPS — 1 yr',
            'pps_5_years' => 'PPS — 5 yr',
            'spps' => 'SPPS',
            'short_term_expert' => 'Short Term Expert',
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
            ->listed()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (self $type): array => [$type->id => $type->formLabel])
            ->all();
    }
}
