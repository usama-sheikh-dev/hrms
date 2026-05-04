<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorInfo extends Model
{
    use HasFactory;

    protected $table = 'tbl_assessors_basic_profile';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'assesorId'; // Note: Database has typo 'assesorId' instead of 'assessorId'

    /**
     * The attributes that are mass assignable.
     * Note: Database uses mixed naming (some camelCase, some with underscores, some with capital letters)
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uid', // Foreign key to login.loginId
        'assessorReg',
        'Name', // Note: Database uses 'Name' (capital N)
        'Father_Name', // Note: Database uses 'Father_Name' (with underscore)
        'Gender',
        'DOB',
        'CNIC',
        'photo',
        'DateNotification',
        'DateofJoining',
        'sessionId',
        'districtId',
        'Permanent_Address', // Note: Database uses 'Permanent_Address'
        'Official_Address',
        'Official',
        'Mobile',
        'Home',
        'Email',
        'qualification',
        'prof_qualification',
        'trade',
        'designation',
        'Current_Institution',
        'instituteId',
        'experience',
        'tevtaId',
        'regionId',
        'tehsil_id',
        'trade_expert1',
        'trade_expert2',
        'active',
        'certified',
        'certified_cmt',
        'certified_mt',
        'cert_printed',
        'cert_issued',
        'status_nts',
        'date_issued',
        'serial_no',
        'orgId',
        'programId',
        'locked',
        'cnt',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'DOB' => 'date',
            'DateNotification' => 'date',
            'DateofJoining' => 'date',
            'date_issued' => 'date',
            'experience' => 'integer',
            'sessionId' => 'integer',
            'districtId' => 'integer',
            'instituteId' => 'integer',
            'tevtaId' => 'integer',
            'regionId' => 'integer',
            'tehsil_id' => 'integer',
            'trade_expert1' => 'integer',
            'trade_expert2' => 'integer',
            'active' => 'integer',
            'certified' => 'integer',
            'certified_cmt' => 'integer',
            'certified_mt' => 'integer',
            'cert_printed' => 'integer',
            'cert_issued' => 'integer',
            'status_nts' => 'integer',
            'orgId' => 'integer',
            'programId' => 'integer',
            'locked' => 'integer',
            'cnt' => 'integer',
            'uid' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the user (login) that owns this assessor info.
     * Note: Uses 'uid' (standard naming) - maps to login.loginId
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uid', 'loginId');
    }

    /**
     * Get the region for this assessor info.
     * Note: Uses 'regionId' (camelCase) - maps to tbl_region.regionId
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regionId', 'regionId');
    }

    /**
     * Get the district for this assessor info.
     * Note: Uses 'districtId' (camelCase) - maps to tbl_ref_district.districtId
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'districtId', 'districtId');
    }

    /**
     * Get the tehsil for this assessor info.
     * Note: assessors_info.tehsil_id maps to tehsiles.tehsil_id (not tehsiles.id).
     */
    public function tehsil(): BelongsTo
    {
        return $this->belongsTo(Tehsil::class, 'tehsil_id', 'tehsilId');
    }

    /**
     * Get qualification expertise 1.
     */
    public function qualificationExpertOne(): BelongsTo
    {
        return $this->belongsTo(Qualification::class, 'trade_expert1', 'qualificationId');
    }

    /**
     * Alias for backward compatibility
     */
    public function tradeExpertOne(): BelongsTo
    {
        return $this->qualificationExpertOne();
    }

    /**
     * Get qualification expertise 2.
     */
    public function qualificationExpertTwo(): BelongsTo
    {
        return $this->belongsTo(Qualification::class, 'trade_expert2', 'qualificationId');
    }

    /**
     * Alias for backward compatibility
     */
    public function tradeExpertTwo(): BelongsTo
    {
        return $this->qualificationExpertTwo();
    }
}

