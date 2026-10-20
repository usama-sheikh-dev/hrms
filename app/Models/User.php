<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\HasUserRoles;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * @method bool hasRole(string|int|array $role, ?string $scopeType = null, ?int $scopeId = null)
 * @method bool hasAnyRole(array $roles, ?string $scopeType = null, ?int $scopeId = null)
 * @method bool hasAllRoles(array $roles, ?string $scopeType = null, ?int $scopeId = null)
 * @method \Illuminate\Support\Collection getRoles()
 * @method \Illuminate\Support\Collection getPermissionsViaRoles(?string $scopeType = null, ?int $scopeId = null)
 * @method \Illuminate\Support\Collection getDirectPermissions(?string $scopeType = null, ?int $scopeId = null)
 * @method \Illuminate\Support\Collection getAllPermissions(?string $scopeType = null, ?int $scopeId = null)
 * @method bool hasPermission(string $permission, ?string $scopeType = null, ?int $scopeId = null, ?string $operation = null)
 * @method $this assignRole($role, ?string $scopeType = 'global', ?int $scopeId = null, ?int $assignedBy = null, ?\DateTime $expiresAt = null)
 * @method $this removeRole($role, ?string $scopeType = null, ?int $scopeId = null)
 * @method $this syncRoles(array $roles, ?string $scopeType = 'global', ?int $scopeId = null)
 */
class User extends Authenticatable implements CanResetPasswordContract
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use CanResetPassword, HasFactory, HasUserRoles, Notifiable;

    /**
     * The table associated with the model (login table for authentication).
     *
     * @var string
     */
    protected $table = 'login';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'loginId';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The attributes that are mass assignable.
     * These map to the 'login' table columns (camelCase).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'Name',              // Maps from 'name' (login table uses 'Name')
        'username',
        'email',
        'password',
        'profilePicture',
        'rememberToken',     // Maps from 'remember_token'
        'emailVerifiedAt',   // Maps from 'email_verified_at'
        'systemId',          // Maps from 'system_id'
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'rememberToken',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'emailVerifiedAt' => 'datetime',
            'password' => 'hashed',
            'systemId' => 'integer',
            'status' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    /**
     * Get the name of the "remember me" token column.
     * Override Laravel's default 'remember_token' to use 'rememberToken' (camelCase).
     */
    public function getRememberTokenName(): string
    {
        return 'rememberToken';
    }

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /**
     * Get the institute user record (from tbl_institute_users).
     * This provides access to institute-specific user data.
     */
    public function instituteUser()
    {
        return $this->hasOne(InstituteUser::class, 'uid', 'loginId');
    }

    /**
     * Accessor for 'name' attribute - maps from 'Name' column.
     */
    public function getNameAttribute()
    {
        return $this->attributes['Name'] ?? null;
    }

    /**
     * Mutator for 'name' attribute - maps to 'Name' column.
     */
    public function setNameAttribute($value)
    {
        $this->attributes['Name'] = $value;
    }

    /**
     * Get the 'approve' status from tbl_institute_users.
     */
    public function getApproveAttribute()
    {
        if (! Schema::hasTable('tbl_institute_users')) {
            return null;
        }

        return $this->instituteUser?->approve ?? null;
    }

    /**
     * Get the 'otp' from tbl_institute_users.
     */
    public function getOtpAttribute()
    {
        if (! Schema::hasTable('tbl_institute_users')) {
            return null;
        }

        return $this->instituteUser?->otp ?? null;
    }

    /**
     * Get the 'otpExpiresAt' from tbl_institute_users.
     */
    public function getOtpExpiresAtAttribute()
    {
        if (! Schema::hasTable('tbl_institute_users')) {
            return null;
        }

        return $this->instituteUser?->otpExpiresAt ?? null;
    }

    /**
     * Get the 'otpVerified' from tbl_institute_users.
     */
    public function getOtpVerifiedAttribute()
    {
        if (! Schema::hasTable('tbl_institute_users')) {
            return false;
        }

        return $this->instituteUser?->otpVerified ?? false;
    }

    /**
     * Profile picture path (institute user, login.profilePicture, or linked HRMS employee).
     */
    public function getProfilePictureAttribute(): ?string
    {
        if (Schema::hasTable('tbl_institute_users')) {
            $this->loadMissing('instituteUser');
            $fromInstitute = $this->instituteUser?->profilePicture;
            if (filled($fromInstitute)) {
                return $fromInstitute;
            }
        }

        if (Schema::hasColumn($this->getTable(), 'profilePicture')) {
            $fromLogin = $this->attributes['profilePicture'] ?? null;
            if (filled($fromLogin)) {
                return $fromLogin;
            }
        }

        if (Schema::hasTable('hrms_employees')) {
            $fromEmployee = HrmsEmployee::query()
                ->where('uid', (int) $this->getAuthIdentifier())
                ->value('profilePhoto');

            if (filled($fromEmployee)) {
                return $fromEmployee;
            }
        }

        return null;
    }

    /**
     * Public URL for the profile picture when the file exists on the public disk.
     * Avoids 403/404 console noise when the DB path is stale or storage is unlinked.
     */
    public function profilePictureUrl(): ?string
    {
        $path = $this->profile_picture;
        if (! filled($path)) {
            return null;
        }

        $relative = ltrim(str_replace('\\', '/', (string) $path), '/');
        $relative = preg_replace('#^storage/#', '', $relative) ?? $relative;

        if (! Storage::disk('public')->exists($relative)) {
            return null;
        }

        return asset('storage/'.$relative);
    }

    /**
     * Get the 'id' attribute (alias for loginId for backward compatibility).
     */
    public function getIdAttribute()
    {
        return $this->attributes['loginId'] ?? null;
    }

    /**
     * Get the institute (parent table) for this user.
     * Note: tbl_institute uses 'uid' (standard naming) which maps to login.loginId.
     */
    public function institute()
    {
        return $this->hasOne(Institute::class, 'uid', 'loginId');
    }

    /**
     * Get the facilities compliance (consolidated basic info) for this user.
     * Note: This relationship is accessed through InstituteUser now.
     * Use: $user->instituteUser->regFacilitiesCompliance instead
     *
     * @deprecated Access through InstituteUser instead
     */
    public function regFacilitiesCompliance()
    {
        // Access through InstituteUser: $user->instituteUser->regFacilitiesCompliance
        return $this->hasOneThrough(
            RegFacilitiesCompliance::class,
            InstituteUser::class,
            'uid', // Foreign key on InstituteUser table
            'instituteUserId', // Foreign key on RegFacilitiesCompliance table
            'loginId', // Local key on User table
            'instituteUserId' // Local key on InstituteUser table
        );
    }

    /**
     * Get the applications for this user.
     * Note: This relationship is accessed through InstituteUser now.
     * Use: $user->instituteUser->applications instead
     *
     * @deprecated Access through InstituteUser instead
     */
    public function applications()
    {
        // Access through InstituteUser: $user->instituteUser->applications
        return $this->hasManyThrough(
            InstituteApplication::class,
            InstituteUser::class,
            'uid', // Foreign key on InstituteUser table
            'instituteUserId', // Foreign key on InstituteApplication table
            'loginId', // Local key on User table
            'instituteUserId' // Local key on InstituteUser table
        );
    }

    /**
     * Get the system that this user belongs to.
     * Note: Uses 'systemId' (camelCase) instead of 'system_id'.
     * Updated to use SysSystem model for unified RBAC.
     */
    public function system()
    {
        return $this->belongsTo(SysSystem::class, 'systemId', 'systemId');
    }

    /**
     * Override the save method to handle both login and tbl_institute_users tables.
     * This ensures data is synchronized between both tables when needed.
     */
    public function save(array $options = [])
    {
        $saved = parent::save($options);

        // If this is an institute user, also update tbl_institute_users
        if ($saved && Schema::hasTable('tbl_institute_users') && $this->instituteUser) {
            // Sync basic fields to institute user table
            $this->instituteUser->update([
                'name' => $this->Name,
                'email' => $this->email,
            ]);
        }

        return $saved;
    }

    /**
     * Create a new user in both login and tbl_institute_users tables.
     * This is a helper method for registration.
     */
    public static function createWithInstituteUser(array $loginData, array $instituteUserData = [])
    {
        DB::beginTransaction();

        try {
            // Create login record
            $login = static::create($loginData);

            // Create institute user record
            $instituteUserData['uid'] = $login->loginId;
            $instituteUser = InstituteUser::create($instituteUserData);

            DB::commit();

            // Reload the login record with institute user relationship
            return $login->load('instituteUser');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
