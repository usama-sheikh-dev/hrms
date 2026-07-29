<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsOfficeScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Office type catalog — exactly 3 rows:
 * Head Office, Regional Office, Sub Office.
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

    public static function idForType(string $type): ?int
    {
        $id = match ($type) {
            HrmsOfficeScope::HEAD_OFFICE => self::head()?->id,
            HrmsOfficeScope::REGIONAL_OFFICE => self::regional()?->id,
            HrmsOfficeScope::SUB_OFFICE => self::sub()?->id,
            default => null,
        };

        return $id !== null ? (int) $id : null;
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
}
