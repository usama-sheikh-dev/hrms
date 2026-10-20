<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsOfficeScope;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeePosting extends Model
{
    protected $table = 'hrms_employee_postings';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'employeeTypeId',
        'designationId',
        'placeOfPostingId',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'directorId',
        'deputyDirectorId',
        'assistantDirectorId',
        'reportingSeatId',
        'dateFrom',
        'dateTo',
        'duration',
        'opsEnabled',
        'opsDesignationId',
        'remarks',
        'isCurrent',
        'postedBy',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'employeeTypeId' => 'integer',
            'designationId' => 'integer',
            'placeOfPostingId' => 'integer',
            'orgHeadId' => 'integer',
            'orgRegionalOfficeId' => 'integer',
            'orgSubOfficeId' => 'integer',
            'orgWingId' => 'integer',
            'directorId' => 'integer',
            'deputyDirectorId' => 'integer',
            'assistantDirectorId' => 'integer',
            'reportingSeatId' => 'integer',
            'opsDesignationId' => 'integer',
            'postedBy' => 'integer',
            'isCurrent' => 'boolean',
            'opsEnabled' => 'boolean',
            'dateFrom' => 'date',
            'dateTo' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeType::class, 'employeeTypeId');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function opsDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'opsDesignationId');
    }

    public function placeOfPosting(): BelongsTo
    {
        return $this->belongsTo(HrmsOffice::class, 'placeOfPostingId');
    }

    /** @deprecated Use placeOfPosting() */
    public function centre(): BelongsTo
    {
        return $this->placeOfPosting();
    }

    public function orgHead(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'orgHeadId');
    }

    public function orgRegionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'orgRegionalOfficeId');
    }

    public function orgSubOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSubOffice::class, 'orgSubOfficeId');
    }

    public function orgWing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'orgWingId');
    }

    public function director(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDirector::class, 'directorId');
    }

    /** @deprecated Use director() */
    public function orgSection(): BelongsTo
    {
        return $this->director();
    }

    public function deputyDirector(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDeputyDirector::class, 'deputyDirectorId');
    }

    /** @deprecated Use deputyDirector() */
    public function orgSubSection1(): BelongsTo
    {
        return $this->deputyDirector();
    }

    public function assistantDirector(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgAssistantDirector::class, 'assistantDirectorId');
    }

    /** @deprecated Use assistantDirector() */
    public function orgSubSection2(): BelongsTo
    {
        return $this->assistantDirector();
    }

    public function postedByLogin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postedBy', 'loginId');
    }

    /**
     * Legacy attribute aliases so existing readers keep working after column renames.
     */
    protected function centreId(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['placeOfPostingId'] ?? null,
        );
    }

    protected function orgSectionId(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['directorId'] ?? null,
        );
    }

    protected function orgSubSection1Id(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['deputyDirectorId'] ?? null,
        );
    }

    protected function orgSubSection2Id(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['assistantDirectorId'] ?? null,
        );
    }

    /**
     * Derived from placeOfPostingId → hrms_offices.type.
     */
    protected function officeScope(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if ($this->relationLoaded('placeOfPosting') && $this->placeOfPosting) {
                    return (string) $this->placeOfPosting->type;
                }

                if ($this->relationLoaded('centre') && $this->centre) {
                    return (string) $this->centre->type;
                }

                if (filled($this->attributes['placeOfPostingId'] ?? null)) {
                    return HrmsOfficeScope::typeFromOfficeId((int) $this->attributes['placeOfPostingId']) ?? $value;
                }

                return filled($value) ? (string) $value : null;
            },
        );
    }
}
