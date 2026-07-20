<?php

namespace App\Models;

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
        'positionId',
        'projectId',
        'name',
        'payScaleLabel',
        'allowsTimeScale',
        'roleLevelCode',
        'level',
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
            'positionId' => 'integer',
            'projectId' => 'integer',
            'allowsTimeScale' => 'boolean',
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

    public function orgWing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'orgWingId');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(HrmsPosition::class, 'positionId');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsPositionProject::class, 'projectId');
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

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'designationId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Designation options filtered by employment type (and optional project / SPPS).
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

        return static::query()
            ->active()
            ->whereHas(
                'employeeTypes',
                fn ($query) => $query->where('hrms_employee_types.id', (int) $employeeTypeId),
            )
            ->when(
                $withoutProject,
                fn ($query) => $query->whereNull('projectId'),
            )
            ->when(
                ! $withoutProject && filled($projectId),
                fn ($query) => $query->where('projectId', (int) $projectId),
            )
            ->with('project:id,name')
            ->orderBy('payScaleLabel')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(function (self $designation): array {
                $parts = [$designation->name];
                if (filled($designation->payScaleLabel)) {
                    $parts[] = $designation->payScaleLabel;
                }
                if ($designation->project && filled($designation->project->name)) {
                    $parts[] = $designation->project->name;
                }

                return [(int) $designation->id => implode(' — ', $parts)];
            })
            ->all();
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
