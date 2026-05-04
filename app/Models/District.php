<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $table = 'tbl_ref_district';
    
    protected $primaryKey = 'districtId';
    
    public $timestamps = true;
    
    protected $fillable = [
        'districtName',
        'population',
        'male_pop',      // Note: Database uses snake_case for this
        'female_pop',    // Note: Database uses snake_case for this
        'regionId',
        'provinceId',
        'longitute',
        'latitute',
        'isActive',
    ];
    
    protected $casts = [
        'districtId' => 'integer',
        'regionId' => 'integer',
        'provinceId' => 'integer',
        'population' => 'integer',
        'male_pop' => 'integer',
        'female_pop' => 'integer',
        'isActive' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the province that owns this district (geographic location).
     * Note: Uses 'provinceId' (camelCase) - maps to tbl_ref_province.provinceId
     * This is the PRIMARY geographic relationship (required)
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'provinceId', 'provinceId');
    }

    /**
     * Get the region that owns this district (organizational management).
     * Note: Uses 'regionId' (camelCase) - maps to tbl_region.regionId
     * This is an OPTIONAL organizational relationship
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regionId', 'regionId');
    }

    /**
     * Get the tehsils for this district.
     * Note: tbl_ref_tehsiles uses 'districtId' (camelCase) - maps to tbl_ref_district.districtId
     */
    public function tehsils(): HasMany
    {
        return $this->hasMany(Tehsil::class, 'districtId', 'districtId');
    }
}


