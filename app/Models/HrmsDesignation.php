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
        'name',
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

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'designationId');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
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
