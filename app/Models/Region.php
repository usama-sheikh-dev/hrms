<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasFactory;

    protected $table = 'tbl_region';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'regionId';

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
        'regionName',
        'qabId',
        'tevtaId',
        'districts', // Comma-separated district IDs
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    protected $casts = [
        'regionId' => 'integer',
        'qabId' => 'integer',
        'tevtaId' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Get the QAB (Qualification Awarding Body) that this region is linked to.
     * Note: Optional organizational relationship
     */
    public function qab(): BelongsTo
    {
        return $this->belongsTo(QualificationAwardingBody::class, 'qabId', 'qabId');
    }

    /**
     * Get the TEVTA that this region is linked to.
     * Note: Optional organizational relationship
     */
    public function tevta(): BelongsTo
    {
        return $this->belongsTo(Tevta::class, 'tevtaId', 'tevtaId');
    }

    /**
     * Get the districts that belong to this region (organizational management).
     * Note: Uses 'regionId' (camelCase) - maps to tbl_ref_district.regionId
     * This is an OPTIONAL organizational relationship
     */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class, 'regionId', 'regionId');
    }

    /**
     * Get the institutes that belong to this region (organizational management).
     * Note: Uses 'regionId' (camelCase) - maps to tbl_institute.regionId
     * This is an OPTIONAL organizational relationship
     */
    public function institutes(): HasMany
    {
        return $this->hasMany(Institute::class, 'regionId', 'regionId');
    }
}
