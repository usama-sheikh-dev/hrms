<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstituteUser extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tbl_institute_users';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'instituteUserId';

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
        'uid',              // Foreign key to login.loginId
        'systemId',         // System assignment
        'name',
        'email',
        'otp',
        'otpExpiresAt',
        'approve',
        'status',
        'otpVerified',
        'profilePicture',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'uid' => 'integer',
            'systemId' => 'integer',
            'approve' => 'integer',
            'status' => 'integer',
            'otpVerified' => 'boolean',
            'otpExpiresAt' => 'datetime',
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
     * Get the login record that owns this institute user.
     */
    public function login(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uid', 'loginId');
    }
}
