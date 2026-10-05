<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsOrgType extends Model
{
    protected $table = 'hrms_org_types';

    public static $snakeAttributes = false;

    public const NAME_HEAD = 'Head';

    public const NAME_DIRECTOR_GENERAL_WING = 'Director General (Wing)';

    public const NAME_DIRECTOR = 'Director';

    public const NAME_DEPUTY_DIRECTOR = 'Deputy Director';

    public const NAME_ASSISTANT_DIRECTOR = 'Assistant Director';

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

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

    public function designations(): HasMany
    {
        return $this->hasMany(HrmsDesignation::class, 'orgTypeId');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * @return array<int|string, string>
     */
    public static function selectOptions(): array
    {
        return once(static fn (): array => static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all());
    }

    /**
     * Org types are deactivated, not removed.
     */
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
