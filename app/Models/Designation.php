<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Designation extends Model
{
    use HasFactory;

    /**
     * Table: reg_designations
     * This table will be created via migration
     */
    protected $table = 'reg_designations';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'designationName', // Assuming camelCase
    ];

    protected $casts = [
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the convenor infos for this designation.
     * Note: Uses 'designationId' (camelCase) - maps to tbl_conveners_info.designationId
     */
    public function convenorInfos(): HasMany
    {
        return $this->hasMany(ConvenorInfo::class, 'designationId', 'id');
    }
}







