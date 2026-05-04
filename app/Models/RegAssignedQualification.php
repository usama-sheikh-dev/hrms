<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class RegAssignedQualification extends Model
{
    use HasFactory;

    protected $table = 'reg_assigned_qualifications';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'instAssignedQualId';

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
        'instituteId',
        'instituteUserId', // Foreign key to tbl_institute_users.instituteUserId
        'qualificationId',
        'status',
        'requestedCapacity',
        'approvedCapacity',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'instituteId' => 'integer',
        'instituteUserId' => 'integer',
        'qualificationId' => 'integer',
        'requestedCapacity' => 'integer',
        'approvedCapacity' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the institute that owns this assigned qualification.
     * Note: Uses 'instituteId' (camelCase) - maps to tbl_institute.instituteId
     */
    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class, 'instituteId', 'instituteId');
    }

    /**
     * Get the institute user that requested/created this assigned qualification.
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
            'instituteUserId', // Local key on RegAssignedQualification table
            'uid' // Local key on InstituteUser table
        );
    }

    /**
     * Get the qualification that is assigned.
     * Note: Uses 'qualificationId' (camelCase) - maps to tbl_qualification_registration.qualificationId
     */
    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class, 'qualificationId', 'qualificationId');
    }

    /**
     * Alias for qualification() - for backward compatibility
     */
    public function trade(): BelongsTo
    {
        return $this->qualification();
    }
}
