<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NvqfLevel extends Model
{
    use HasFactory;

    /**
     * Table: nvqf_levels
     * This replaces the old trade_levels table
     * Uses nvqf_level column from tbl_qualification_registration as foreign key
     */
    protected $table = 'nvqf_levels';

    protected $fillable = [
        'levelName',
        'qualificationName',
        'duration',
    ];

    protected $casts = [
        'duration' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the qualifications for this qualification level.
     * Note: Uses 'nvqf_level' column in tbl_qualification_registration
     */
    public function qualifications(): HasMany
    {
        return $this->hasMany(Qualification::class, 'nvqf_level', 'id');
    }
}
