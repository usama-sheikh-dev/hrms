<?php

namespace App\Models;

use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeTypeDetail;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class HrmsEmployee extends Model
{
    protected $table = 'hrms_employees';

    public static $snakeAttributes = false;

    /**
     * When true, {@see \App\Observers\HrmsEmployeeObserver} skips designation/organogram match checks.
     * Used by demo seeders so catalog designations can be attached without full placement wiring.
     */
    public static bool $skipDesignationPlacementValidation = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'isActive' => true,
    ];

    protected $fillable = [
        'employeeCode',
        'empNumber',
        'bioEmpId',
        'fullName',
        'fatherName',
        'maritalStatus',
        'spouseName',
        'spouseInService',
        'spouseDepartment',
        'spouseCity',
        'email',
        'officialEmail',
        'phone',
        'officePhone',
        'emergencyContactNumber',
        'emergencyContactName',
        'emergencyContactRelationship',
        'dualNationality',
        'dualNationalityCountry',
        'cnic',
        'passportNo',
        'dateOfBirth',
        'gender',
        'bloodGroup',
        'chronicDisease',
        'address',
        'permanentAddress',
        'bankBranchName',
        'accountTitle',
        'accountNumberIban',
        'profilePhoto',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'directorId',
        'deputyDirectorId',
        'assistantDirectorId',
        'designationId',
        'timeScalePayScaleId',
        'employeeTypeId',
        'joiningDate',
        'status',
        'isActive',
        'inactiveReason',
        'inactiveDate',
        'specialization',
        'degreeName',
        'technicalQualification',
        'domicileProvinceId',
        'domicileDistrictId',
        'placeOfBirth',
        'qualificationId',
        'uid',
    ];

    protected function casts(): array
    {
        return [
            'orgHeadId' => 'integer',
            'orgRegionalOfficeId' => 'integer',
            'orgSubOfficeId' => 'integer',
            'orgWingId' => 'integer',
            'directorId' => 'integer',
            'deputyDirectorId' => 'integer',
            'assistantDirectorId' => 'integer',
            'designationId' => 'integer',
            'timeScalePayScaleId' => 'integer',
            'employeeTypeId' => 'integer',
            'domicileProvinceId' => 'integer',
            'domicileDistrictId' => 'integer',
            'qualificationId' => 'integer',
            'uid' => 'integer',
            'gender' => 'integer',
            'isActive' => 'boolean',
            'dateOfBirth' => 'date',
            'inactiveDate' => 'date',
            'joiningDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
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

    /**
     * Legacy attribute aliases after orgSectionId → directorId rename.
     */
    protected function orgSectionId(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['directorId'] ?? null,
            set: fn ($value) => ['directorId' => $value],
        );
    }

    protected function orgSubSection1Id(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['deputyDirectorId'] ?? null,
            set: fn ($value) => ['deputyDirectorId' => $value],
        );
    }

    protected function orgSubSection2Id(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['assistantDirectorId'] ?? null,
            set: fn ($value) => ['assistantDirectorId' => $value],
        );
    }

    /**
     * Virtual — derived from designation Org Type (not a DB column).
     */
    protected function roleLevelCode(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                $designation = $this->relationLoaded('designation')
                    ? $this->getRelation('designation')
                    : null;

                if ($designation === null && filled($this->attributes['designationId'] ?? $this->designationId ?? null)) {
                    $designation = $this->designation()->with('orgType')->first();
                    if ($designation) {
                        $this->setRelation('designation', $designation);
                    }
                } elseif ($designation instanceof HrmsDesignation && ! $designation->relationLoaded('orgType')) {
                    $designation->loadMissing('orgType');
                }

                return HrmsDesignationPlacement::roleLevelCodeForDesignation(
                    $designation instanceof HrmsDesignation ? $designation : null
                );
            },
            set: function (?string $value): array {
                // Not persisted — Org Type on designation is the source of truth.
                return [];
            },
        );
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function timeScalePayScale(): BelongsTo
    {
        return $this->belongsTo(HrmsPayScale::class, 'timeScalePayScaleId');
    }

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeType::class, 'employeeTypeId');
    }

    public function resolvedProject(): ?HrmsProject
    {
        // Prefer eager-loaded type-detail project relations (list/view).
        $this->loadMissing(['contractPsdp.project', 'contractSpps.project', 'shortTermDetail.project']);

        $fromRelation = $this->contractPsdp?->project
            ?? $this->contractSpps?->project
            ?? $this->shortTermDetail?->project;

        if ($fromRelation instanceof HrmsProject) {
            return $fromRelation;
        }

        $id = HrmsEmployeeTypeDetail::projectId($this);

        return $id ? HrmsProject::query()->find($id) : null;
    }

    /**
     * Effective pay scale grade: Time Scale grant when set, otherwise designation BPS.
     */
    public function resolvedPayScaleGrade(): ?string
    {
        $this->loadMissing(['timeScalePayScale', 'designation.payScale']);

        $fromTimeScale = trim((string) ($this->timeScalePayScale?->name ?? ''));
        if ($fromTimeScale !== '') {
            return $fromTimeScale;
        }

        $fromDesignation = $this->designation?->payScaleLabel();

        return filled($fromDesignation) ? (string) $fromDesignation : null;
    }

    public function resolvedQuota(): ?HrmsQuota
    {
        $id = HrmsEmployeeTypeDetail::quotaId($this);

        return $id ? HrmsQuota::query()->find($id) : null;
    }

    protected function projectId(): Attribute
    {
        return Attribute::make(get: fn (): ?int => HrmsEmployeeTypeDetail::projectId($this));
    }

    protected function quotaId(): Attribute
    {
        return Attribute::make(get: fn (): ?int => HrmsEmployeeTypeDetail::quotaId($this));
    }

    protected function governmentServiceEntryDate(): Attribute
    {
        return $this->makeDetailDateAttribute(fn (): ?string => HrmsEmployeeTypeDetail::governmentServiceEntryDate($this));
    }

    protected function dateOfRetirement(): Attribute
    {
        return $this->makeDetailDateAttribute(fn (): ?string => HrmsEmployeeTypeDetail::endDateString($this));
    }

    protected function previousDepartmentName(): Attribute
    {
        return Attribute::make(get: fn (): ?string => HrmsEmployeeTypeDetail::previousDepartmentName($this));
    }

    protected function previousDesignationWithBps(): Attribute
    {
        return Attribute::make(get: fn (): ?string => HrmsEmployeeTypeDetail::previousDesignationWithBps($this));
    }

    protected function initialDeputationPeriodMonths(): Attribute
    {
        return Attribute::make(get: fn (): ?int => HrmsEmployeeTypeDetail::initialDeputationPeriodMonths($this));
    }

    /** @deprecated Use initialDeputationPeriodMonths */
    protected function initialDeputationPeriodYears(): Attribute
    {
        return Attribute::make(get: fn (): ?int => HrmsEmployeeTypeDetail::initialDeputationPeriodMonths($this));
    }

    protected function deputationCompletionDate(): Attribute
    {
        return $this->makeDetailDateAttribute(fn (): ?string => HrmsEmployeeTypeDetail::deputationCompletionDate($this));
    }

    protected function firstTimePostingInNavttc(): Attribute
    {
        return Attribute::make(get: fn (): ?string => HrmsEmployeeTypeDetail::firstTimePostingInNavttc($this));
    }

    protected function deputationTermNumber(): Attribute
    {
        return Attribute::make(get: fn (): ?string => HrmsEmployeeTypeDetail::deputationTermNumber($this));
    }

    protected function deputationFileNo(): Attribute
    {
        return Attribute::make(get: fn (): ?string => HrmsEmployeeTypeDetail::deputationFileNo($this));
    }

    protected function duration(): Attribute
    {
        return Attribute::make(get: fn (): ?string => HrmsEmployeeTypeDetail::durationLabel($this));
    }

    /**
     * Build a date Attribute from a type-detail string resolver.
     * Must not declare Attribute as the PHP return type — Laravel treats every
     * Attribute-returning method as a zero-arg mutator during attribute discovery.
     *
     * @param  callable(): ?string  $resolver
     */
    private function makeDetailDateAttribute(callable $resolver)
    {
        return Attribute::make(get: static function () use ($resolver): ?Carbon {
            $value = $resolver();

            if (! filled($value)) {
                return null;
            }

            try {
                return Carbon::parse($value)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        });
    }

    public function documents(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDocument::class, 'employeeId');
    }

    public function postings(): HasMany
    {
        return $this->hasMany(HrmsEmployeePosting::class, 'employeeId')->orderByDesc('dateFrom');
    }

    public function serviceRecords(): HasMany
    {
        return $this->hasMany(HrmsEmployeeServiceRecord::class, 'employeeId')->orderByDesc('dateFrom');
    }

    public function familyMembers(): HasMany
    {
        return $this->hasMany(HrmsEmployeeFamilyMember::class, 'employeeId')
            ->orderByRaw('CASE WHEN dateOfBirth IS NULL THEN 1 ELSE 0 END')
            ->orderBy('dateOfBirth')
            ->orderBy('id');
    }

    public function currentPosting(): HasOne
    {
        return $this->hasOne(HrmsEmployeePosting::class, 'employeeId')
            ->ofMany(['id' => 'max'], fn ($query) => $query->where('isCurrent', true));
    }

    /**
     * Newest posting by date (fallback when none is marked current).
     */
    public function latestPosting(): HasOne
    {
        return $this->hasOne(HrmsEmployeePosting::class, 'employeeId')
            ->ofMany(['dateFrom' => 'max', 'id' => 'max']);
    }

    public function disciplinaryActions(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDisciplinaryAction::class, 'employeeId')->orderByDesc('actionDate');
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(HrmsEmployeeTraining::class, 'employeeId')->orderByDesc('dateFrom');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(HrmsEmployeeEducation::class, 'employeeId')->orderByDesc('id');
    }

    public function houseRequisitions(): HasMany
    {
        return $this->hasMany(HrmsEmployeeHouseRequisition::class, 'employeeId')->orderByDesc('createdAt');
    }

    public function medicalReimbursements(): HasMany
    {
        return $this->hasMany(HrmsEmployeeMedicalReimbursement::class, 'employeeId')->orderByDesc('dateOfLatter');
    }

    public function deathCases(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDeathCase::class, 'employeeId')->orderByDesc('dateOfDeath');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(HrmsEmployeeCharge::class, 'employeeId')->orderByDesc('startDate')->orderByDesc('id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(HrmsEmployeePromotion::class, 'employeeId')->orderByDesc('promotionDate')->orderByDesc('id');
    }

    public function timeScales(): HasMany
    {
        return $this->hasMany(HrmsEmployeeTimeScale::class, 'employeeId')->orderByDesc('effectiveDate')->orderByDesc('id');
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(HrmsEmployeeExtension::class, 'employeeId')->orderByDesc('extensionFrom')->orderByDesc('id');
    }

    /**
     * @deprecated Use {@see extensions()}. Alias kept so existing eager-loads keep working.
     */
    public function appointmentPeriods(): HasMany
    {
        return $this->hasMany(HrmsEmployeeExtension::class, 'employeeId')->orderByDesc('extensionFrom')->orderByDesc('id');
    }

    public function deputationOuts(): HasMany
    {
        return $this->hasMany(HrmsDeputationOut::class, 'employeeId')->orderByDesc('startDate')->orderByDesc('id');
    }

    public function regularDetail(): HasOne
    {
        return $this->hasOne(HrmsEmployeeRegular::class, 'employeeId');
    }

    public function deputationIn(): HasOne
    {
        return $this->hasOne(HrmsEmployeeDeputationIn::class, 'employeeId');
    }

    public function contractSpps(): HasOne
    {
        return $this->hasOne(HrmsEmployeeContractSpps::class, 'employeeId');
    }

    public function contractPsdp(): HasOne
    {
        return $this->hasOne(HrmsEmployeeContractPsdp::class, 'employeeId');
    }

    public function resourcePersonDetail(): HasOne
    {
        return $this->hasOne(HrmsEmployeeResourcePerson::class, 'employeeId');
    }

    public function shortTermDetail(): HasOne
    {
        return $this->hasOne(HrmsEmployeeShortTerm::class, 'employeeId');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(HrmsAttendance::class, 'employeeId')->orderByDesc('attendanceDate');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(HrmsLeaveRequest::class, 'employeeId')->orderByDesc('startDate');
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(HrmsLeaveBalance::class, 'employeeId');
    }

    public function domicileProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'domicileProvinceId', 'provinceId');
    }

    public function domicileDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'domicileDistrictId', 'districtId');
    }

    public function hrQualification(): BelongsTo
    {
        return $this->belongsTo(HrmsQualification::class, 'qualificationId');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uid', 'loginId');
    }

    public function getFullNameAttribute(): string
    {
        return filled($this->attributes['fullName'] ?? null)
            ? trim((string) $this->attributes['fullName'])
            : '';
    }

    /**
     * HRMS "delete" keeps the row and marks the employee inactive.
     */
    public function delete()
    {
        if (! $this->exists) {
            return false;
        }

        return $this->markInactive();
    }

    public function markInactive(?string $reason = null, ?string $inactiveDate = null): bool
    {
        if (! $this->isActive && $this->status === 'inactive') {
            return true;
        }

        $this->isActive = false;
        $this->status = 'inactive';
        if (Schema::hasColumn($this->getTable(), 'inactiveReason')) {
            $this->inactiveReason = filled($reason) ? trim($reason) : null;
        }
        if (Schema::hasColumn($this->getTable(), 'inactiveDate')) {
            $this->inactiveDate = filled($inactiveDate)
                ? $inactiveDate
                : now()->toDateString();
        }

        return $this->save();
    }

    public function markActive(): bool
    {
        if ($this->isActive && $this->status === 'active') {
            return true;
        }

        $this->isActive = true;
        $this->status = 'active';
        if (Schema::hasColumn($this->getTable(), 'inactiveReason')) {
            $this->inactiveReason = null;
        }
        if (Schema::hasColumn($this->getTable(), 'inactiveDate')) {
            $this->inactiveDate = null;
        }

        return $this->save();
    }

    public function isCurrentlyActive(): bool
    {
        return (bool) $this->isActive && $this->status === 'active';
    }

    public function scopeActive($query)
    {
        return $query->where('isActive', true)->where('status', 'active');
    }

    /**
     * Employees with no valid current posting: never posted, only past postings,
     * or a posting still marked current whose dateTo is before today.
     *
     * @param  Builder<HrmsEmployee>  $query
     * @return Builder<HrmsEmployee>
     */
    public function scopeWithoutActivePosting(Builder $query, ?string $asOfDate = null): Builder
    {
        $today = $asOfDate ?? now()->toDateString();

        return $query->whereDoesntHave('postings', function (Builder $postingQuery) use ($today): void {
            $postingQuery
                ->where('isCurrent', true)
                ->where(function (Builder $openOrFuture) use ($today): void {
                    $openOrFuture
                        ->whereNull('dateTo')
                        ->orWhereDate('dateTo', '>=', $today);
                });
        });
    }
}
