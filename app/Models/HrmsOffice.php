<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsOfficeScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

/**
 * Office type catalog (Head / Regional / Sub / Admin Pool).
 *
 * Actual locations live on organogram tier tables; posts/employees reference
 * those via orgHeadId / orgRegionalOfficeId / orgSubOfficeId, and use
 * centreId only for the office type.
 */
class HrmsOffice extends Model
{
    protected $table = 'hrms_offices';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    public const CODE_HEAD = 'HEAD_OFFICE';

    public const CODE_REGIONAL = 'REGIONAL_OFFICE';

    public const CODE_SUB = 'SUB_OFFICE';

    public const CODE_ADMIN_POOL = 'ADMIN_POOL';

    protected $fillable = [
        'code',
        'externalId',
        'name',
        'type',
        'provinceId',
        'sortOrder',
        'isActive',
        'status',
        'isFixed',
    ];

    protected function casts(): array
    {
        return [
            'provinceId' => 'integer',
            'sortOrder' => 'integer',
            'isActive' => 'boolean',
            'isFixed' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(HrmsPost::class, 'centreId');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('status', 'active')
                ->orWhere(function (Builder $inner): void {
                    $inner->whereNull('status')->where('isActive', true);
                });
        });
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public static function head(): ?self
    {
        return self::query()->where('code', self::CODE_HEAD)->first()
            ?? self::query()->ofType(HrmsOfficeScope::HEAD_OFFICE)->first();
    }

    public static function regional(): ?self
    {
        return self::query()->where('code', self::CODE_REGIONAL)->first()
            ?? self::query()->ofType(HrmsOfficeScope::REGIONAL_OFFICE)->first();
    }

    public static function sub(): ?self
    {
        return self::query()->where('code', self::CODE_SUB)->first()
            ?? self::query()->ofType(HrmsOfficeScope::SUB_OFFICE)->first();
    }

    public static function adminPool(): ?self
    {
        return self::query()->where('code', self::CODE_ADMIN_POOL)->first()
            ?? self::query()->ofType(HrmsOfficeScope::ADMIN_POOL)->first();
    }

    public static function idForType(string $type): ?int
    {
        $id = match ($type) {
            HrmsOfficeScope::HEAD_OFFICE => self::head()?->id,
            HrmsOfficeScope::REGIONAL_OFFICE => self::regional()?->id,
            HrmsOfficeScope::SUB_OFFICE => self::sub()?->id,
            HrmsOfficeScope::ADMIN_POOL => self::adminPool()?->id,
            default => self::query()->ofType($type)->value('id'),
        };

        return $id !== null ? (int) $id : null;
    }

    /**
     * Active office types for dropdowns: [['id' => type, 'name' => name], ...].
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function typeDropdownOptions(): array
    {
        if (! Schema::hasTable('hrms_offices')) {
            return [];
        }

        return self::query()
            ->active()
            ->whereNotNull('type')
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get(['type', 'name'])
            ->map(static fn (self $office): array => [
                'id' => (string) $office->type,
                'name' => (string) $office->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function typeValues(): array
    {
        return array_values(array_map(
            static fn (array $option): string => $option['id'],
            self::typeDropdownOptions(),
        ));
    }

    public function isHeadOffice(): bool
    {
        return $this->type === HrmsOfficeScope::HEAD_OFFICE;
    }

    public function isRegionalOffice(): bool
    {
        return $this->type === HrmsOfficeScope::REGIONAL_OFFICE;
    }

    public function isSubOffice(): bool
    {
        return $this->type === HrmsOfficeScope::SUB_OFFICE;
    }

    public function isAdminPool(): bool
    {
        return $this->type === HrmsOfficeScope::ADMIN_POOL;
    }
}
