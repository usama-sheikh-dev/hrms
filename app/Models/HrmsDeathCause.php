<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsDeathCause extends Model
{
    protected $table = 'hrms_death_cause';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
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

    public function deathCases(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDeathCase::class, 'deathCauseId');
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

    public static function labelFor(int|string|null $id): string
    {
        if (! filled($id)) {
            return '—';
        }

        $name = static::query()->whereKey((int) $id)->value('name');

        return filled($name) ? (string) $name : '—';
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
