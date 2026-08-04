<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HrmsAttendanceType extends Model
{
    protected $table = 'hrms_attendance_types';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const CODE_PRESENT = 'present';

    public const CODE_ABSENT = 'absent';

    public const CODE_LATE = 'late';

    public const CODE_ON_DUTY = 'on_duty';

    public const CODE_TOO_LATE = 'too_late';

    public const CODE_OFFICIAL_DUTY = 'official_duty';

    public const CODE_EARNED_LEAVE = 'earned_leave';

    public const CODE_OFFICIAL_TOUR = 'official_tour';

    protected $fillable = [
        'code',
        'name',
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * @return array<string, string> code => name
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
     * Display names used in UI dropdowns.
     *
     * @return list<string>
     */
    public static function activeNames(): array
    {
        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name')
            ->map(fn ($name): string => (string) $name)
            ->values()
            ->all();
    }

    public static function nameForCode(string $code): ?string
    {
        $name = static::query()->where('code', $code)->value('name');

        return filled($name) ? (string) $name : null;
    }
}
