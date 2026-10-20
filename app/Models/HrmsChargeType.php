<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmsChargeType extends Model
{
    protected $table = 'hrms_charge_types';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const POSITION_CURRENT = 'current';

    public const POSITION_ONE_UP = 'one_up';

    /** Current designation plus one level higher. */
    public const POSITION_CURRENT_AND_ONE_UP = 'current_and_one_up';

    protected $fillable = [
        'name',
        'positionRule',
        'autoFilledDate',
        'days',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * @return array<int|string, string>
     */
    public static function selectOptions(): array
    {
        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function activeIds(): array
    {
        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->all();
    }

    public static function positionRuleFor(int|string|null $id): ?string
    {
        if (! filled($id)) {
            return null;
        }

        $rule = static::query()->whereKey((int) $id)->value('positionRule');

        return filled($rule) ? (string) $rule : null;
    }

    public static function autoFillsDate(int|string|null $id): bool
    {
        if (! filled($id)) {
            return false;
        }

        return (string) static::query()->whereKey((int) $id)->value('autoFilledDate') === 'yes';
    }

    public static function daysFor(int|string|null $id): int
    {
        if (! filled($id)) {
            return 0;
        }

        return max(0, (int) static::query()->whereKey((int) $id)->value('days'));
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
