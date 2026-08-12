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

    /** Current designation plus one level higher (Additional Charge). */
    public const POSITION_CURRENT_AND_ONE_UP = 'current_and_one_up';

    protected $fillable = [
        'code',
        'name',
        'positionRule',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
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
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'code')
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function activeCodes(): array
    {
        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->pluck('code')
            ->map(fn ($code): string => (string) $code)
            ->all();
    }

    public static function positionRuleFor(?string $code): ?string
    {
        if (! filled($code)) {
            return null;
        }

        $rule = static::query()->where('code', $code)->value('positionRule');

        return filled($rule) ? (string) $rule : null;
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
