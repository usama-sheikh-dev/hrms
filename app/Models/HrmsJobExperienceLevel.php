<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class HrmsJobExperienceLevel extends Model
{
    protected $table = 'hrms_job_experience_levels';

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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable('hrms_job_experience_levels');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(HrmsJob::class, 'experienceLevelId');
    }

    /**
     * Dropdown options: id => name (stored on hrms_jobs.experienceLevelId).
     *
     * @return array<string, string>
     */
    public static function selectOptions(int|string|null $includeId = null): array
    {
        if (! self::tableReady()) {
            return [];
        }

        $options = static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
            ->all();

        $includeId = filled($includeId) ? (string) $includeId : '';
        if ($includeId !== '' && ! array_key_exists($includeId, $options)) {
            $name = static::query()->whereKey($includeId)->value('name');
            if (filled($name)) {
                $options = [$includeId => (string) $name] + $options;
            }
        }

        return $options;
    }
}
