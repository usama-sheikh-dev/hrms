<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Province extends Model
{
    use HasFactory;

    protected $table = 'tbl_ref_province';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'provinceId';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'provinceName',
        'provAbbr',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    protected $casts = [
        'provinceId' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Get the districts for this province (geographic location).
     * Note: Uses 'provinceId' (camelCase) - maps to tbl_ref_district.provinceId
     * Geographic hierarchy: Province → District → Institute
     */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class, 'provinceId', 'provinceId');
    }

    /**
     * Get the institutes for this province (geographic location).
     * Note: Geographic hierarchy: Province → District → Institute
     * This relationship goes through districts
     */
    public function institutes(): HasManyThrough
    {
        return $this->hasManyThrough(
            Institute::class,
            District::class,
            'provinceId', // Foreign key on districts table
            'districtId', // Foreign key on institutes table
            'provinceId', // Local key on provinces table
            'districtId' // Local key on districts table
        );
    }

    /**
     * Get the tevtas for this region.
     * Note: Uses 'provinceId' in tbl_ref_tevta (not provinceId)
     */
    public function tevtas(): HasMany
    {
        return $this->hasMany(Tevta::class, 'provinceId', 'provinceId');
    }
}


