<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsEmployee extends Model
{
    protected $table = 'hrms_employees';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'employee_code',
        'emp_number',
        'first_name',
        'last_name',
        'email',
        'phone',
        'cnic',
        'date_of_birth',
        'gender',
        'address',
        'profile_photo',
        'department_id',
        'designation_id',
        'project_id',
        'manager_id',
        'employment_type',
        'joining_date',
        'status',
        'is_active',
        'specialization',
        'date_of_retirement',
        'domicile_province_id',
        'qualification_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'department_id' => 'integer',
            'designation_id' => 'integer',
            'project_id' => 'integer',
            'manager_id' => 'integer',
            'domicile_province_id' => 'integer',
            'qualification_id' => 'integer',
            'user_id' => 'integer',
            'is_active' => 'boolean',
            'date_of_birth' => 'date',
            'joining_date' => 'date',
            'date_of_retirement' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmsDepartment::class, 'department_id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designation_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(HrmsEmployeeDocument::class, 'employee_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(HrmsProject::class, 'project_id');
    }

    public function domicileProvince(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'domicile_province_id', 'provinceId');
    }

    public function hrQualification(): BelongsTo
    {
        return $this->belongsTo(AmsHrQualification::class, 'qualification_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'loginId');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /**
     * HRMS "delete" keeps the row and only clears the active flag.
     */
    public function delete()
    {
        if (! $this->exists) {
            return false;
        }

        if (! $this->is_active) {
            return true;
        }

        $this->is_active = false;

        return $this->save();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('status', 'active');
    }
}
