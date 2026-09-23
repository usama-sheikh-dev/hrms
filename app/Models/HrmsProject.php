<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsProject extends Model
{
    protected $table = 'hrms_projects';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    public const CATEGORY_PSDP = 'psdp';

    public const CATEGORY_SHORT_TERM = 'short_term';

    protected $fillable = [
        'code',
        'name',
        'category',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function designations(): HasMany
    {
        return $this->hasMany(HrmsDesignation::class, 'projectId');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'projectId');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopePsdp(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_PSDP);
    }

    public function scopeShortTerm(Builder $query): Builder
    {
        return $query->where('category', self::CATEGORY_SHORT_TERM);
    }

    public function scopeForCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Active projects for an employment type (by category + designation links).
     *
     * @return array<string, string> id => name
     */
    public static function selectOptionsForEmployeeType(mixed $employeeTypeId): array
    {
        if (! filled($employeeTypeId)) {
            return [];
        }

        $typeId = (int) $employeeTypeId;

        return once(function () use ($typeId): array {
            $typeCode = HrmsEmployeeType::query()
                ->whereKey($typeId)
                ->value('code');

            $category = match ($typeCode) {
                'short_term_expert' => self::CATEGORY_SHORT_TERM,
                'contract_psdp', 'contract' => self::CATEGORY_PSDP,
                default => null,
            };

            return static::query()
                ->active()
                ->when(
                    filled($category),
                    fn (Builder $query) => $query->where('category', $category),
                )
                ->whereHas(
                    'designations',
                    fn ($query) => $query
                        ->where('status', 'active')
                        ->whereHas(
                            'employeeTypes',
                            fn ($q) => $q->where('hrms_employee_types.id', $typeId),
                        ),
                )
                ->orderBy('name', 'asc')
                ->get(['id', 'name'])
                ->mapWithKeys(fn (self $project): array => [
                    (string) $project->id => (string) $project->name,
                ])
                ->all();
        });
    }

    /**
     * Projects are deactivated, not removed, when deleted from admin.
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
