<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tehsil extends Model
{
    protected $table = 'tbl_ref_tehsiles';
    
    protected $primaryKey = 'tehsilId';
    
    public $timestamps = true;
    
    protected $fillable = [
        'districtId',
        'tehsilName',
    ];
    
    protected $casts = [
        'tehsilId' => 'integer',
        'districtId' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the district that owns this tehsil.
     * Note: Uses 'districtId' (camelCase) - maps to tbl_ref_district.districtId
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'districtId', 'districtId');
    }
}

