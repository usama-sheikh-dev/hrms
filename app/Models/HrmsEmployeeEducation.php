<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class HrmsEmployeeEducation extends Model
{
    protected $table = 'hrms_employee_educations';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'qualificationId',
        'degreeName',
        'specialization',
        'technicalQualification',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'qualificationId' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(HrmsQualification::class, 'qualificationId');
    }

    public function specializations(): HasMany
    {
        return $this->hasMany(HrmsEmployeeEducationSpecialization::class, 'educationId')
            ->orderBy('sortOrder')
            ->orderBy('id');
    }

    public function technicalQualifications(): HasMany
    {
        return $this->hasMany(HrmsEmployeeEducationTechnicalQualification::class, 'educationId')
            ->orderBy('sortOrder')
            ->orderBy('id');
    }

    /**
     * Display label: child rows joined, falling back to legacy snapshot column.
     */
    public function specializationLabel(): string
    {
        return implode(', ', $this->specializationNames());
    }

    /**
     * Display label: child rows joined, falling back to legacy snapshot column.
     */
    public function technicalQualificationLabel(): string
    {
        return implode(', ', $this->technicalQualificationNames());
    }

    /**
     * Ordered specialization names for view lists (child rows, else legacy column).
     *
     * @return list<string>
     */
    public function specializationNames(): array
    {
        return $this->namesList(
            $this->relationLoaded('specializations') ? $this->specializations : null,
            $this->specialization
        );
    }

    /**
     * Ordered technical qualification / course names for view lists.
     *
     * @return list<string>
     */
    public function technicalQualificationNames(): array
    {
        return $this->namesList(
            $this->relationLoaded('technicalQualifications') ? $this->technicalQualifications : null,
            $this->technicalQualification
        );
    }

    /**
     * @param  Collection<int, Model>|null  $rows
     * @return list<string>
     */
    private function namesList(?Collection $rows, mixed $legacy): array
    {
        if ($rows !== null && $rows->isNotEmpty()) {
            $names = $rows
                ->map(fn ($row): string => trim((string) ($row->name ?? '')))
                ->filter(fn (string $name): bool => $name !== '')
                ->values()
                ->all();

            if ($names !== []) {
                return $names;
            }
        }

        if (filled($legacy)) {
            return [(string) $legacy];
        }

        return [];
    }
}
