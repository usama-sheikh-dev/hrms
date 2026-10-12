<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsEmployeeTypeCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsProject extends Model
{
    protected $table = 'hrms_projects';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'name',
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

    /**
     * Active projects linked to the given project-scoped employment type
     * (via designations tagged to that type — same catalog as Designation module).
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

            // Project catalogs apply to Contract (PSDP) and Short Term — not Contract (SPPS).
            if (! HrmsEmployeeTypeCatalog::usesProjectDesignations(is_string($typeCode) ? $typeCode : null)) {
                return [];
            }

            return static::query()
                ->active()
                ->whereHas('designations', function ($q) use ($typeId): void {
                    $q->active()
                        ->whereHas(
                            'employeeTypes',
                            fn ($rel) => $rel->where('hrms_employee_types.id', $typeId),
                        );
                })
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
