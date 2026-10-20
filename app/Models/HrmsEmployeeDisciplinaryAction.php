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
        'penaltyTypeId',
        'penaltyId',
        'actionType',
        'actionDate',
        'authority',
        'severity',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'penaltyTypeId' => 'integer',
            'penaltyId' => 'integer',
            'actionDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function penaltyType(): BelongsTo
    {
        return $this->belongsTo(HrmsPenaltyType::class, 'penaltyTypeId');
    }

    public function penalty(): BelongsTo
    {
        return $this->belongsTo(HrmsPenalty::class, 'penaltyId');
    }

    public function typeDisplayName(): string
    {
        if ($this->relationLoaded('penaltyType') && $this->penaltyType) {
            return (string) $this->penaltyType->name;
        }

        if (filled($this->penaltyTypeId)) {
            $name = HrmsPenaltyType::query()->whereKey((int) $this->penaltyTypeId)->value('name');
            if (filled($name)) {
                return (string) $name;
            }
        }

        return filled($this->severity) ? (string) $this->severity : '—';
    }

    public function penaltyDisplayName(): string
    {
        if ($this->relationLoaded('penalty') && $this->penalty) {
            return (string) $this->penalty->name;
        }

        if (filled($this->penaltyId)) {
            $name = HrmsPenalty::query()->whereKey((int) $this->penaltyId)->value('name');
            if (filled($name)) {
                return (string) $name;
            }
        }

        return filled($this->actionType) ? (string) $this->actionType : '—';
    }
}
