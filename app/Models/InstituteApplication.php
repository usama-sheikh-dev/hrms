<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class InstituteApplication extends Model
{
    use HasFactory;

    protected $table = 'reg_institute_applications';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'instApplicationId';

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
        'instituteUserId',           // Foreign key to tbl_institute_users.instituteUserId
        'instituteId',               // Foreign key to tbl_institute.instituteId (camelCase)
        'status',
        'isInitiatedApplication',   // Maps from is_initiated_application
        'isApprovedForVisit',        // Maps from is_approved_for_visit
        'visitAssignMode',           // 0 = Manually, 1 = Auto (location-based convenor/assessor suggestion)
        'visitAssignProposedDate',   // Proposed visit date when Auto mode is confirmed
        'visitAssignInvitationLinkExpiresAt',
        'visitAssignConvenorCount',
        'visitAssignAssessorCount',
        'initiatedAt',               // Maps from initiated_at
        'applicationType',           // Maps from application_type
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'instituteUserId' => 'integer',
        'instituteId' => 'integer',
        'isApprovedForVisit' => 'boolean',
        'isInitiatedApplication' => 'boolean',
        'visitAssignMode' => 'integer', // 0 = Manually, 1 = Auto
        'visitAssignProposedDate' => 'date',
        'visitAssignInvitationLinkExpiresAt' => 'datetime',
        'visitAssignConvenorCount' => 'integer',
        'visitAssignAssessorCount' => 'integer',
        'initiatedAt' => 'datetime',
        'status' => 'integer',
        'applicationType' => 'integer',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the id attribute (alias for instApplicationId for backward compatibility).
     * This allows code to use $application->id instead of $application->instApplicationId
     */
    public function getIdAttribute()
    {
        return $this->instApplicationId;
    }

    /**
     * Get the institute (parent table) that owns this application.
     * Note: Uses 'instituteId' (camelCase) - maps to tbl_institute.instituteId
     */
    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class, 'instituteId', 'instituteId');
    }

    /**
     * Get the reg facilities compliance information through the institute (parent table).
     * This is accessed via: $application->institute->regFacilitiesCompliance
     */
    public function getRegFacilitiesComplianceAttribute()
    {
        return $this->institute?->regFacilitiesCompliance;
    }

    /**
     * Get the institute user that owns this application.
     * Note: instituteUserId references tbl_institute_users.instituteUserId (PK)
     */
    public function instituteUser(): BelongsTo
    {
        return $this->belongsTo(InstituteUser::class, 'instituteUserId', 'instituteUserId');
    }

    /**
     * Get the login (user) record through institute user.
     * Note: This provides access to the universal login record via the institute user profile.
     */
    public function login(): HasOneThrough
    {
        return $this->hasOneThrough(
            User::class,
            InstituteUser::class,
            'instituteUserId', // Foreign key on InstituteUser table
            'loginId', // Foreign key on User table
            'instituteUserId', // Local key on InstituteApplication table
            'uid' // Local key on InstituteUser table
        );
    }

    /**
     * Alias for backward compatibility - use instituteUser() instead
     * @deprecated Use instituteUser() instead
     */
    public function user(): BelongsTo
    {
        return $this->instituteUser();
    }

    /**
     * Get the visits for this application.
     * Note: Uses 'applicationId' (camelCase) - maps to reg_institute_visits.applicationId
     */
    public function visits(): HasMany
    {
        return $this->hasMany(InstituteVisit::class, 'applicationId', 'instApplicationId');
    }

    /**
     * Get the deposit slips for this application.
     * Note: Uses 'instApplicationId' (camelCase) - maps to reg_deposit_slips.instApplicationId
     */
    public function depositSlips(): HasMany
    {
        return $this->hasMany(DepositSlip::class, 'instApplicationId', 'instApplicationId');
    }

    /**
     * Get the evaluations for this application.
     * Note: Uses 'applicationId' (camelCase) - maps to reg_institute_applications.instApplicationId
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(InstituteEvaluation::class, 'applicationId', 'instApplicationId');
    }

    /**
     * Post-visit NAVTTC recommendation batches sent from Visit Details (Visited tab).
     */
    public function visitRecommendationBatches(): HasMany
    {
        return $this->hasMany(VisitRecommendationBatch::class, 'inst_application_id', 'instApplicationId');
    }

    /**
     * tbl_ref_application_types IDs used for the registration workflow row (not Affiliation).
     * New/Renewal/Reapply choice for fees lives on reg_registration_documents.applicationTypeId.
     */
    public static function registrationWorkflowApplicationTypeIds(): array
    {
        $ids = ApplicationType::query()
            ->whereIn('typeName', ['New Registration', 'Renewal', 'Reapply'])
            ->pluck('applicationTypeId')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();

        return $ids !== [] ? $ids : ['1'];
    }

    public static function affiliationApplicationTypeId(): string
    {
        $id = ApplicationType::where('typeName', 'Affiliation')->value('applicationTypeId');

        return $id !== null ? (string) $id : '2';
    }
}
