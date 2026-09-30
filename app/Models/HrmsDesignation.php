<?php

namespace App\Models;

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
        'payScaleGrade',
        'allowsTimeScale',
        'timeScaleBps',
        'timeScaleDate',
        'roleLevelCode',
        'status',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'orgSectionId',
        'orgSubSection1Id',
        'orgSubSection2Id',
    ];

    protected function casts(): array
    {
        return [
            'employeeTypeId' => 'integer',
            'projectId' => 'integer',
            'payScaleId' => 'integer',
            'allowsTimeScale' => 'boolean',
            'timeScaleBps' => 'integer',
            'timeScaleDate' => 'date',
            'orgHeadId' => 'integer',
            'orgRegionalOfficeId' => 'integer',
            'orgSubOfficeId' => 'integer',
            'orgWingId' => 'integer',
            'orgSectionId' => 'integer',
            'orgSubSection1Id' => 'integer',
            'orgSubSection2Id' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function payScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'payScaleId');
    }

    /**
     * Display label for pay scale (relation name, else legacy string column).
     */
    public function payScaleLabel(): ?string
    {
        $fromRelation = $this->relationLoaded('payScale')
            ? $this->payScale?->name
            : ($this->payScaleId ? $this->payScale()->value('name') : null);

        if (filled($fromRelation)) {
            return (string) $fromRelation;
        }

        $legacy = trim((string) ($this->attributes['payScaleGrade'] ?? ''));

        return $legacy !== '' ? $legacy : null;
    }

    public function orgWing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'orgWingId');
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
     * Designation options filtered by employment type (and SPPS / Resource Person when withoutProject).
     * Project is independent of designation for PSDP / Short Term — $projectId is accepted for
     * call-site compatibility but does not filter the list.
     * Unique by name so duplicate catalog rows (e.g. Regular + Deputation copies) do not appear twice.
     * Membership is driven by the designation↔type pivot (Create/Edit sync this).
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

        return once(function () use ($typeId, $withoutProject): array {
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
                ->orderBy('id')
                ->orderBy('payScaleGrade')
                ->orderBy('name')
                ->get(['id', 'name', 'payScaleGrade', 'roleLevelCode', 'orgSubSection2Id'])
                ->filter(fn (self $designation): bool => trim((string) $designation->name) !== '')
                ->unique(fn (self $designation): string => mb_strtolower(trim((string) $designation->name)))
                ->sortBy([
                    fn (self $designation): string => (string) ($designation->payScaleGrade ?? ''),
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
