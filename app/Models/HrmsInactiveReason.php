<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class HrmsInactiveReason extends Model
{
    protected $table = 'hrms_inactive_reasons';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'name',
        'requiresOtherDetail',
        'requiresDeputation',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'requiresOtherDetail' => 'boolean',
            'requiresDeputation' => 'boolean',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable('hrms_inactive_reasons');
    }

    /**
     * @return array<int|string, string> id => name
     */
    public static function selectOptions(): array
    {
        if (! self::tableReady()) {
            return [];
        }

        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
            ->all();
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function checkboxOptions(): array
    {
        return collect(self::selectOptions())
            ->map(fn (string $name, string $id): array => [
                'id' => $id,
                'name' => $name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function knownStoredLabels(): array
    {
        if (! self::tableReady()) {
            return [];
        }

        return static::query()
            ->active()
            ->where('requiresOtherDetail', false)
            ->orderBy('sortOrder')
            ->pluck('name')
            ->map(fn ($name): string => (string) $name)
            ->values()
            ->all();
    }

    public static function findActiveById(int|string $id): ?self
    {
        if (! self::tableReady() || ! filled($id) || ! ctype_digit((string) $id)) {
            return null;
        }

        return static::query()
            ->active()
            ->whereKey((int) $id)
            ->first();
    }

    public static function labelForId(int|string|null $id): string
    {
        if (! filled($id)) {
            return '—';
        }

        $row = self::findActiveById($id);

        return $row?->name ?? '—';
    }

    public static function isValidId(int|string|null $id): bool
    {
        return self::findActiveById($id ?? '') !== null;
    }
}
