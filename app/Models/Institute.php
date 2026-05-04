<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institute extends Model
{
    use HasFactory;

    protected $table = 'tbl_institute';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'instituteId';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uid',                       // Foreign key to login.loginId (standard naming)
        'instituteName',             // Maps from institute_name
        'instituteCode',
        'principalName',             // Maps from focal_person_name / principal_name
        'principalCnic',             // Principal CNIC (13 digits)
        'principalPhone',            // Maps from focal_person_mobile / principal_mobile
        'phone',
        'email',                     // Principal / focal person email
        'PostalAddress',
        'instituteTypeId',
        'regionId',                  // Maps from region_id
        'districtId',                // Maps from district_id
        'townId',                    // Maps from tehsil_id (tbl_institute uses townId)
        'tevtaId',
        'qabId',
        'organizationId',
        'registrationdate',
        'createdAt',
        'updatedAt',
        'filledSteps',  // Comma-separated step group IDs for registration completion
        // Note: Many fields from old institutes table may not exist in tbl_institute
        // Only include fields that actually exist in the new table
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'uid' => 'integer',
        'instituteTypeId' => 'integer',
        'regionId' => 'integer',
        'districtId' => 'integer',
        'townId' => 'integer',
        'tevtaId' => 'integer',
        'qabId' => 'integer',
        'organizationId' => 'integer',
        'registrationdate' => 'date',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the id attribute (alias for instituteId for backward compatibility).
     * This allows code to use $institute->id instead of $institute->instituteId
     */
    public function getIdAttribute()
    {
        return $this->instituteId;
    }

    /**
     * Institute id for email activity logs: tbl_institute.uid = login.loginId, else latest application for institute user.
     */
    public static function idForEmailActivityUser(?User $user): ?int
    {
        if ($user === null) {
            return null;
        }

        $loginId = (int) $user->getKey();
        if ($loginId === 0) {
            return null;
        }

        $id = static::query()->where('uid', $loginId)->value('instituteId');
        if ($id !== null) {
            return (int) $id;
        }

        $user->loadMissing('instituteUser');
        if ($user->instituteUser === null) {
            return null;
        }

        $appId = InstituteApplication::query()
            ->where('instituteUserId', $user->instituteUser->instituteUserId)
            ->orderByDesc('instApplicationId')
            ->value('instituteId');

        return $appId !== null ? (int) $appId : null;
    }

    /**
     * Get the user (login) that owns this institute basic information.
     * Note: tbl_institute uses 'uid' (standard naming) which references login.loginId
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uid', 'loginId');
    }

    /**
     * Get the body (affiliation body) that this institute is registered from.
     */
    public function instituteRegisteredFrom(): BelongsTo
    {
        return $this->belongsTo(Body::class, 'institute_registered_from_id', 'id');
    }

    /**
     * Get the region that this institute belongs to (organizational management).
     * Note: Uses 'regionId' (camelCase) - maps to tbl_region.regionId
     * This is an OPTIONAL organizational relationship
     * For geographic location, use district->province instead
     */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regionId', 'regionId');
    }

    /**
     * Get the province that this institute belongs to (geographic location).
     * Note: This is accessed through district relationship
     * Geographic hierarchy: Province → District → Institute
     * Use: $institute->district->province
     */
    // Note: Province relationship is accessed through district
    // Use: $institute->district->province instead of direct relationship

    /**
     * Get the district that this institute belongs to.
     * Note: Uses 'districtId' (camelCase) instead of 'district_id'
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'districtId', 'districtId');
    }

    /**
     * Get the tehsil that this institute belongs to.
     * Note: tbl_institute uses 'townId' instead of 'tehsil_id'
     */
    public function tehsil(): BelongsTo
    {
        return $this->belongsTo(Tehsil::class, 'townId', 'tehsilId');
    }

    /**
     * Get the facilities compliance record for this institute.
     * Note: Uses 'instituteId' (camelCase) - maps to tbl_institute.instituteId
     */
    public function regFacilitiesCompliance(): HasOne
    {
        return $this->hasOne(RegFacilitiesCompliance::class, 'instituteId', 'instituteId');
    }

    /**
     * Get the applications for this institute.
     * Note: Uses 'instituteId' (camelCase) - maps to tbl_institute.instituteId
     */
    public function applications(): HasMany
    {
        return $this->hasMany(InstituteApplication::class, 'instituteId', 'instituteId');
    }
    /**
     * Get the evaluations for this institute.
     * Note: Uses 'instituteId' (camelCase) - maps to tbl_institute.instituteId
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(InstituteEvaluation::class, 'instituteId', 'instituteId');
    }

    /**
     * Get the latest generated registration certificate for this institute.
     */
    public function latestCertificate(): HasOne
    {
        return $this->hasOne(RegInstituteCertificate::class, 'instituteId', 'instituteId')
            ->latestOfMany('instCertificateId');
    }
}
