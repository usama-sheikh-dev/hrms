<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsEmployee extends Model
{
    protected $table = 'hrms_employees';

    public static $snakeAttributes = false;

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
        'firstName',
        'lastName',
        'email',
        'phone',
        'cnic',
        'dateOfBirth',
        'gender',
        'duration',
        'address',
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
        'managerId',
        'employeeTypeId',
        'joiningDate',
        'status',
        'isActive',
        'specialization',
        'dateOfRetirement',
        'domicileProvinceId',
        'qualificationId',
        'userId',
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
            'managerId' => 'integer',
            'employeeTypeId' => 'integer',
            'domicileProvinceId' => 'integer',
            'qualificationId' => 'integer',
            'userId' => 'integer',
            'isActive' => 'boolean',
            'dateOfBirth' => 'date',
            'joiningDate' => 'date',
            'dateOfRetirement' => 'date',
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

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'managerId');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(self::class, 'managerId');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDocument::class, 'employeeId');
    }

    public function postings(): HasMany
    {
        return $this->hasMany(HrmsEmployeePosting::class, 'employeeId')->orderByDesc('dateFrom');
    }

    public function trainingRecords(): HasMany
    {
        return $this->hasMany(HrmsEmployeeTrainingRecord::class, 'employeeId')->orderByDesc('startDate');
    }

    public function disciplinaryActions(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDisciplinaryAction::class, 'employeeId')->orderByDesc('actionDate');
    }

    public function interTransfers(): HasMany
    {
        return $this->hasMany(HrmsEmployeeInterTransfer::class, 'employeeId')->orderByDesc('effectiveDate');
    }

    public function deputationPeriods(): HasMany
    {
        return $this->hasMany(HrmsDeputationPeriod::class, 'employeeId')->orderByDesc('initialPeriodFrom');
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

    public function onboardingChecklist(): HasMany
    {
        return $this->hasMany(HrmsEmployeeOnboarding::class, 'employeeId')->orderBy('taskId');
    }

    public function domicileProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'domicileProvinceId', 'provinceId');
    }

    public function hrQualification(): BelongsTo
    {
        return $this->belongsTo(AmsHrQualification::class, 'qualificationId');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userId', 'loginId');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    /**
     * HRMS "delete" keeps the row and only clears the active flag.
     */
    public function delete()
    {
        if (! $this->exists) {
            return false;
        }

        if (! $this->isActive) {
            return true;
        }

        $this->isActive = false;

        return $this->save();
    }

    public function scopeActive($query)
    {
        return $query->where('isActive', true)->where('status', 'active');
    }
}
