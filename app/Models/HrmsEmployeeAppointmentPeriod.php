<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeAppointmentPeriod extends Model
{
    protected $table = 'hrms_employee_appointment_periods';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'employeeTypeId',
        'periodFrom',
        'periodTo',
        'extensionFrom',
        'extensionTo',
        'status',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'employeeTypeId' => 'integer',
            'periodFrom' => 'date',
            'periodTo' => 'date',
            'extensionFrom' => 'date',
            'extensionTo' => 'date',
            'context' => 'array',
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

    public function contextValue(string $key, mixed $default = null): mixed
    {
        $context = $this->context;

        if (! is_array($context)) {
            return $default;
        }

        return $context[$key] ?? $default;
    }

    /**
     * Initial appointment term written on create / type change — not an Extension action.
     */
    public function isInitialTerm(): bool
    {
        $source = $this->contextValue('source');

        if (is_string($source) && in_array($source, ['initial_term', 'employment_type_change'], true)) {
            return true;
        }

        return blank($this->extensionFrom) && blank($this->extensionTo);
    }

    /**
     * Rows created via Actions → Extension (or any period with extension dates).
     */
    public function isExtensionRecord(): bool
    {
        return ! $this->isInitialTerm();
    }

    public function getDirectionAttribute(): ?string
    {
        $value = $this->contextValue('direction');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function getPositionAtDepartureAttribute(): ?string
    {
        $value = $this->contextValue('positionAtDeparture');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function employeeTypeLabel(): string
    {
        if ($this->relationLoaded('employeeType') && $this->employeeType) {
            return (string) $this->employeeType->name;
        }

        if (filled($this->employeeTypeId)) {
            $name = HrmsEmployeeType::query()->whereKey($this->employeeTypeId)->value('name');

            return filled($name) ? (string) $name : __('Appointment period');
        }

        return __('Appointment period');
    }
}
