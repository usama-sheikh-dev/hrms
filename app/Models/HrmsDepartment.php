<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsDepartment extends Model
{
    protected $table = 'hrms_departments';

    /**
     * New departments are active by default. Non-active is set when you retire/remove from use (not via this form).
     */
    protected $attributes = [
        'status' => 'active',
    ];

    protected $fillable = [
        'name',
        'code',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function designations(): HasMany
    {
        return $this->hasMany(HrmsDesignation::class, 'department_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'department_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Departments are kept in the database; delete marks them inactive.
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
