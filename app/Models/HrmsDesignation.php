<?php

namespace App\Models;

use App\Support\HrmsEmployeeTypeCatalog;
use App\Support\HrmsNavttcRoleLevels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsDesignation extends Model
{
    protected $table = 'hrms_designations';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeTypeId',
        'projectId',
        'name',
        'payScaleId',
        'orgTypeId',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeTypeId' => 'integer',
            'projectId' => 'integer',
            'payScaleId' => 'integer',
            'orgTypeId' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function payScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'payScaleId');
    }

    public function orgType(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgType::class, 'orgTypeId');
    }

    /**
     * Display label from the linked pay-scale catalog row.
     */
    public function payScaleLabel(): ?string
    {
        $fromRelation = $this->relationLoaded('payScale')
            ? $this->payScale?->name
            : ($this->payScaleId ? $this->payScale()->value('name') : null);

        return filled($fromRelation) ? (string) $fromRelation : null;
    }

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeType::class, 'employeeTypeId');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsProject::class, 'projectId');
    }

    public function employeeTypes(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            HrmsEmployeeType::class,
            'hrms_designation_employee_types',
            'designationId',
            'employeeTypeId',
        );
    }

    /**
     * Employment types for display: pivot tags when present, otherwise the FK type.
     *
     * @return \Illuminate\Support\Collection<int, HrmsEmployeeType>
     */
    public function resolvedEmployeeTypes(): \Illuminate\Support\Collection
    {
        $types = $this->relationLoaded('employeeTypes')
            ? $this->employeeTypes
            : $this->employeeTypes()->orderBy('sortOrder')->orderBy('name')->get();

        if ($types->isNotEmpty()) {
            return $types->values();
        }

        $fallback = $this->relationLoaded('employeeType')
            ? $this->employeeType
            : $this->employeeType()->first();

        return $fallback ? collect([$fallback]) : collect();
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'designationId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Exclude blank / whitespace-only designation names from dropdowns and filters.
     */
    public function scopeWithNonEmptyName($query)
    {
        return $query
            ->whereNotNull('name')
            ->whereRaw("TRIM(name) <> ''");
    }

    /**
     * Map designations to reusable-dropdown options, skipping empty labels.
     *
     * @param  iterable<int, self>  $designations
     * @return list<array{id: string, name: string}>
     */
    public static function toFilterOptions(iterable $designations, bool $uniqueByName = true): array
    {
        $options = [];
        $seenNames = [];

        foreach ($designations as $designation) {
            $name = trim((string) ($designation->name ?? ''));
            if ($name === '') {
                continue;
            }

            $label = trim(HrmsNavttcRoleLevels::designationDisplayName($designation));
            if ($label === '') {
                continue;
            }

            if ($uniqueByName) {
                $nameKey = mb_strtolower($label);
                if (isset($seenNames[$nameKey])) {
                    continue;
                }
                $seenNames[$nameKey] = true;
            }

            $options[] = [
                'id' => (string) $designation->id,
                'name' => $label,
            ];
        }

        return $options;
    }

    /**
     * Designation options filtered by employment type.
     * When $projectId is set, only designations for that project are returned (Contract).
     * When $withoutProject is true, only non-project designations are returned (Short Term / Resource Person).
     * Unique by name so duplicate catalog rows do not appear twice.
     *
     * @return array<int, string>
     */
    public static function selectOptionsForEmployeeType(
        mixed $employeeTypeId,
        mixed $projectId = null,
        bool $withoutProject = false,
    ): array {
        if (! filled($employeeTypeId)) {
            return [];
        }

        $typeId = (int) $employeeTypeId;
        $resolvedProjectId = filled($projectId) ? (int) $projectId : null;

        return once(function () use ($typeId, $withoutProject, $resolvedProjectId): array {
            return static::query()
                ->active()
                ->withNonEmptyName()
                ->whereHas(
                    'employeeTypes',
                    fn ($q) => $q->where('hrms_employee_types.id', $typeId),
                )
                ->when(
                    $withoutProject,
                    fn ($query) => $query->whereNull('projectId'),
                )
                ->when(
                    ! $withoutProject && $resolvedProjectId !== null,
                    function ($query) use ($typeId, $resolvedProjectId): void {
                        $typeCode = HrmsEmployeeType::query()->whereKey($typeId)->value('code');
                        // Contract 1 keeps a shared (projectId null) catalog from former Short Term posts.
                        if (HrmsEmployeeTypeCatalog::isContract1Code(is_string($typeCode) ? $typeCode : null)) {
                            $query->where(function ($inner) use ($resolvedProjectId): void {
                                $inner->where('projectId', $resolvedProjectId)
                                    ->orWhereNull('projectId');
                            });

                            return;
                        }

                        $query->where('projectId', $resolvedProjectId);
                    },
                )
                ->orderBy('id')
                ->orderBy('name')
                ->with(['payScale:id,name'])
                ->get(['id', 'name', 'payScaleId'])
                ->filter(fn (self $designation): bool => trim((string) $designation->name) !== '')
                ->unique(fn (self $designation): string => mb_strtolower(trim((string) $designation->name)))
                ->sortBy([
                    fn (self $designation): string => (string) ($designation->payScaleLabel() ?? ''),
                    fn (self $designation): string => mb_strtolower((string) $designation->name),
                ])
                ->values()
                ->mapWithKeys(fn (self $designation): array => [
                    (string) $designation->id => (string) $designation->name,
                ])
                ->all();
        });
    }

    /**
     * Designations are not removed from the database; delete marks them inactive.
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
