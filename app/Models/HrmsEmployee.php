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
        'departmentId',
        'roleLevelCode',
        'orgHeadId',
        'orgWingId',
        'orgSectionId',
        'orgSubSection1Id',
        'orgSubSection2Id',
        'designationId',
        'projectId',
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
            'departmentId' => 'integer',
            'orgHeadId' => 'integer',
            'orgWingId' => 'integer',
            'orgSectionId' => 'integer',
            'orgSubSection1Id' => 'integer',
            'orgSubSection2Id' => 'integer',
            'designationId' => 'integer',
            'projectId' => 'integer',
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

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmsDepartment::class, 'departmentId');
    }

    public function orgHead(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'orgHeadId');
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

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsProject::class, 'projectId');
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
