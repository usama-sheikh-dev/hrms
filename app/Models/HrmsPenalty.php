<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsPenalty extends Model
{
    protected $table = 'hrms_penalties';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'penaltyTypeId',
        'name',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'penaltyTypeId' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function penaltyType(): BelongsTo
    {
        return $this->belongsTo(HrmsPenaltyType::class, 'penaltyTypeId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * @return array<int|string, string>
     */
    public static function selectOptionsForType(int|string|null $penaltyTypeId): array
    {
        if (! filled($penaltyTypeId)) {
            return [];
        }

        return static::query()
            ->active()
            ->where('penaltyTypeId', (int) $penaltyTypeId)
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function belongsToType(int|string|null $penaltyId, int|string|null $penaltyTypeId): bool
    {
        if (! filled($penaltyId) || ! filled($penaltyTypeId)) {
            return false;
        }

        return static::query()
            ->active()
            ->whereKey((int) $penaltyId)
            ->where('penaltyTypeId', (int) $penaltyTypeId)
            ->exists();
    }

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
}
