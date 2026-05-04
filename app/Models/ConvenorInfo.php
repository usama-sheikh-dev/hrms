<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConvenorInfo extends Model
{
    use HasFactory;

    protected $table = 'tbl_conveners_info';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'convenerId';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uid', // Foreign key to login.loginId (standard naming)
        'districtId',
        'tehsil_id',
        'qualificationId',
        'convenerName',
        'convenerPhone',
        'wingId',
        'designationId',
        'jobTypeId',
        'payScaleId',
        'ESignature', // Note: Database uses 'ESignature' (capital E)
    ];

    protected $casts = [
        'uid' => 'integer',
        'districtId' => 'integer',
        'tehsil_id' => 'integer',
        'qualificationId' => 'integer',
        'wingId' => 'integer',
        'designationId' => 'integer',
        'jobTypeId' => 'integer',
        'payScaleId' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the user (login) that owns this convenor info.
     * Note: Uses 'uid' (standard naming) - maps to login.loginId
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uid', 'loginId');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'districtId', 'districtId');
    }

    /**
     * Tehsil (same convention as assessor: tehsil_id → tehsiles.tehsilId).
     */
    public function tehsil(): BelongsTo
    {
        return $this->belongsTo(Tehsil::class, 'tehsil_id', 'tehsilId');
    }

    public function primaryQualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class, 'qualificationId', 'qualificationId');
    }

    /**
     * Get the wing for this convenor info.
     * Note: Uses 'wingId' (camelCase) - maps to navttc_wings.wingId
     */
    public function wing(): BelongsTo
    {
        return $this->belongsTo(Wing::class, 'wingId', 'wingId');
    }

    /**
     * Get the designation for this convenor info.
     * Note: Uses 'designationId' (camelCase) - maps to reg_designations.id
     */
    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designationId', 'id');
    }

    /**
     * Get the job type for this convenor info.
     * Note: Uses 'jobTypeId' (camelCase) -> tbl_ref_jobs.jodId
     */
    public function jobType(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'jobTypeId', 'jodId');
    }
}


