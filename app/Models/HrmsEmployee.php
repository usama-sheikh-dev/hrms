<?php

namespace App\Models;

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
        'duration',
        'address',
        'permanentAddress',
        'bankBranchName',
        'accountTitle',
        'accountNumberIban',
        'profilePhoto',
        'roleLevelCode',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'orgSectionId',
        'orgSubSection1Id',
        'orgSubSection2Id',
        'designationId',
        'employeeTypeId',
        'projectId',
        'contractScheme',
        'payScaleGrade',
        'quotaId',
        'previousDepartmentName',
        'previousDesignationWithBps',
        'initialDeputationPeriodYears',
        'deputationCompletionDate',
        'firstTimePostingInNavttc',
        'deputationTermNumber',
        'deputationFileNo',
        'joiningDate',
        'governmentServiceEntryDate',
        'status',
        'isActive',
        'inactiveReason',
        'inactiveDate',
        'specialization',
        'degreeName',
        'technicalQualification',
        'dateOfRetirement',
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
            'orgSectionId' => 'integer',
            'orgSubSection1Id' => 'integer',
            'orgSubSection2Id' => 'integer',
            'designationId' => 'integer',
            'employeeTypeId' => 'integer',
            'projectId' => 'integer',
            'quotaId' => 'integer',
            'domicileProvinceId' => 'integer',
            'domicileDistrictId' => 'integer',
            'qualificationId' => 'integer',
            'uid' => 'integer',
            'initialDeputationPeriodYears' => 'integer',
            'isActive' => 'boolean',
            'dateOfBirth' => 'date',
            'inactiveDate' => 'date',
            'joiningDate' => 'date',
            'governmentServiceEntryDate' => 'date',
            'dateOfRetirement' => 'date',
            'deputationCompletionDate' => 'date',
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

    public function orgSection(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSection::class, 'orgSectionId');
    }

    public function orgSubSection1(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSection1::class, 'orgSubSection1Id');
    }

    public function orgSubSection2(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSection2::class, 'orgSubSection2Id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function employeeType(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployeeType::class, 'employeeTypeId');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsProject::class, 'projectId');
    }

    /**
     * Effective pay scale grade: employee snapshot, else designation.
     */
    public function resolvedPayScaleGrade(): ?string
    {
        if (filled($this->payScaleGrade)) {
            return (string) $this->payScaleGrade;
        }

        $fromDesignation = $this->designation?->payScaleGrade;

        return filled($fromDesignation) ? (string) $fromDesignation : null;
    }

    public function quota(): BelongsTo
    {
        return $this->belongsTo(HrmsQuota::class, 'quotaId');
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
        return $this->hasMany(HrmsEmployeeFamilyMember::class, 'employeeId')->orderBy('sortOrder')->orderBy('id');
    }

    public function currentPosting(): HasOne
    {
        return $this->hasOne(HrmsEmployeePosting::class, 'employeeId')
            ->ofMany(['id' => 'max'], fn ($query) => $query->where('isCurrent', true));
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
        return $this->hasMany(HrmsEmployeeMedicalReimbursement::class, 'employeeId')->orderByDesc('dateOfSanction');
    }

    public function deathCases(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDeathCase::class, 'employeeId')->orderByDesc('dateOfDeath');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(HrmsEmployeeTransfer::class, 'employeeId')->orderByDesc('effectiveDate');
    }

    public function appointmentPeriods(): HasMany
    {
        return $this->hasMany(HrmsEmployeeAppointmentPeriod::class, 'employeeId')->orderByDesc('periodFrom');
    }

    public function deputations(): HasMany
    {
        return $this->hasMany(HrmsDeputation::class, 'employeeId')->orderByDesc('dateOfJoiningInNavttc')->orderByDesc('id');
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

    protected static function booted(): void
    {
        static::saving(function (self $employee): void {
            if (filled($employee->designationId)) {
                $designation = HrmsDesignation::query()
                    ->whereKey((int) $employee->designationId)
                    ->first(['projectId', 'payScaleGrade']);

                if ($designation) {
                    if ($designation->projectId !== null) {
                        $employee->projectId = $designation->projectId;
                    }

                    if (filled($designation->payScaleGrade)) {
                        $employee->payScaleGrade = $designation->payScaleGrade;
                    }
                }
            }
        });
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
}
