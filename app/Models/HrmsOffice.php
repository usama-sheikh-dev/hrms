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
 * Organogram create UI merges Regional + Sub into one option in code.
 * Posts/employees use centreId as FK to this table's id; organogram units
 * also store officeId alongside officeScope (dual-write).
 */
class HrmsOffice extends Model
{
    protected $table = 'hrms_offices';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'name',
        'type',
        'sortOrder',
        'isActive',
        'status',
        'isFixed',
    ];

    protected function casts(): array
    {
        return [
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
        return self::query()->ofType(HrmsOfficeScope::HEAD_OFFICE)->first();
    }

    public static function regional(): ?self
    {
        return self::query()->ofType(HrmsOfficeScope::REGIONAL_OFFICE)->first();
    }

    public static function sub(): ?self
    {
        return self::query()->ofType(HrmsOfficeScope::SUB_OFFICE)->first();
    }

    /**
     * @deprecated Catalog no longer stores regional_and_sub; prefer {@see regional()} / {@see sub()}.
     */
    public static function regionalAndSub(): ?self
    {
        return self::query()->ofType(HrmsOfficeScope::REGIONAL_AND_SUB)->first()
            ?? self::regional();
    }

    public static function adminPool(): ?self
    {
        return self::query()->ofType(HrmsOfficeScope::ADMIN_POOL)->first();
    }

    public static function idForType(string $type): ?int
    {
        $id = match ($type) {
            HrmsOfficeScope::HEAD_OFFICE => self::head()?->id,
            HrmsOfficeScope::REGIONAL_OFFICE => self::regional()?->id,
            HrmsOfficeScope::SUB_OFFICE => self::sub()?->id,
            HrmsOfficeScope::REGIONAL_AND_SUB => self::regional()?->id ?? self::regionalAndSub()?->id,
            HrmsOfficeScope::ADMIN_POOL => self::adminPool()?->id,
            default => self::query()->ofType($type)->value('id'),
        };

        return $id !== null ? (int) $id : null;
    }

    /**
     * Active office types for general dropdowns (posting, filters, etc.) — all 4 catalog rows.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function typeDropdownOptions(): array
    {
        if (! Schema::hasTable('hrms_offices')) {
            return [];
        }

        $options = [];

        foreach (
            self::query()
                ->active()
                ->whereNotNull('type')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get(['type', 'name']) as $office
        ) {
            // Legacy catalog row: expand so posting UIs still get Regional + Sub separately.
            if ($office->type === HrmsOfficeScope::REGIONAL_AND_SUB) {
                $options[] = [
                    'id' => HrmsOfficeScope::REGIONAL_OFFICE,
                    'name' => __('Regional Office'),
                ];
                $options[] = [
                    'id' => HrmsOfficeScope::SUB_OFFICE,
                    'name' => __('Sub Office'),
                ];

                continue;
            }

            $options[] = [
                'id' => (string) $office->type,
                'name' => (string) $office->name,
            ];
        }

        return $options;
    }

    /**
     * Wings / Directors / DD / AD Office type dropdown: Head + merged Regional & Sub + Admin Pool.
     * Catalog stores 4 rows; merge is UI-only (regional_and_sub is not a DB type).
     *
     * @return array<int, array{id: string, name: string}>
     */
    public static function wingTypeDropdownOptions(): array
    {
        if (! Schema::hasTable('hrms_offices')) {
            return [];
        }

        $byType = self::query()
            ->active()
            ->whereNotNull('type')
            ->get(['type', 'name'])
            ->keyBy('type');

        if ($byType->isEmpty()) {
            return [];
        }

        $options = [];

        if ($byType->has(HrmsOfficeScope::HEAD_OFFICE)) {
            $options[] = [
                'id' => HrmsOfficeScope::HEAD_OFFICE,
                'name' => (string) $byType->get(HrmsOfficeScope::HEAD_OFFICE)->name,
            ];
        }

        $hasRegional = $byType->has(HrmsOfficeScope::REGIONAL_OFFICE);
        $hasSub = $byType->has(HrmsOfficeScope::SUB_OFFICE);
        $hasMergedLegacy = $byType->has(HrmsOfficeScope::REGIONAL_AND_SUB);

        if ($hasRegional || $hasSub || $hasMergedLegacy) {
            $options[] = [
                'id' => HrmsOfficeScope::REGIONAL_AND_SUB,
                'name' => $hasMergedLegacy
                    ? (string) $byType->get(HrmsOfficeScope::REGIONAL_AND_SUB)->name
                    : __('Regional & Sub Office'),
            ];
        }

        if ($byType->has(HrmsOfficeScope::ADMIN_POOL)) {
            $options[] = [
                'id' => HrmsOfficeScope::ADMIN_POOL,
                'name' => (string) $byType->get(HrmsOfficeScope::ADMIN_POOL)->name,
            ];
        }

        return $options;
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
        return $this->type === HrmsOfficeScope::REGIONAL_OFFICE
            || $this->type === HrmsOfficeScope::REGIONAL_AND_SUB;
    }

    public function isSubOffice(): bool
    {
        return $this->type === HrmsOfficeScope::SUB_OFFICE
            || $this->type === HrmsOfficeScope::REGIONAL_AND_SUB;
    }

    public function isAdminPool(): bool
    {
        return $this->type === HrmsOfficeScope::ADMIN_POOL;
    }
}
