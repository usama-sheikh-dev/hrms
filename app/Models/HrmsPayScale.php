<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsPayScale extends Model
{
    protected $table = 'hrms_pay_scales';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeTypeId',
        'name',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeTypeId' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeType::class, 'employeeTypeId');
    }

    public function designations(): HasMany
    {
        return $this->hasMany(HrmsDesignation::class, 'payScaleId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Pay scales are not removed from the database; delete marks them inactive.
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

    /**
     * Dropdown options for an employment type: id => name.
     *
     * @return array<int|string, string>
     */
    public static function selectOptionsForEmployeeType(int|string|null $employeeTypeId): array
    {
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;
        if ($typeId <= 0) {
            return [];
        }

        return static::query()
            ->active()
            ->where('employeeTypeId', $typeId)
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Resolve pay-scale id for a type + display name (normalized match).
     */
    public static function idForEmployeeTypeAndName(int|string|null $employeeTypeId, ?string $name): ?int
    {
        $typeId = filled($employeeTypeId) ? (int) $employeeTypeId : 0;
        $raw = trim((string) ($name ?? ''));
        if ($typeId <= 0 || $raw === '') {
            return null;
        }

        $normalized = \App\Support\HrmsPayScaleGrades::normalize($raw) ?? $raw;

        $match = static::query()
            ->where('employeeTypeId', $typeId)
            ->where(function ($q) use ($raw, $normalized): void {
                $q->where('name', $raw)
                    ->orWhere('name', $normalized)
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($raw)])
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($normalized)]);
            })
            ->orderBy('id')
            ->value('id');

        return filled($match) ? (int) $match : null;
    }
}
