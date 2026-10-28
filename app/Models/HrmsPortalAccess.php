<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Allowlist for OPS (operations) portal access — Admin / Director / AD-I / AD-II.
 * Having the role in sys_user_roles is not enough; an active grant is required.
 * Stores sys_roles.roleId (aligned with sys_user_roles).
 */
class HrmsPortalAccess extends Model
{
    protected $table = 'hrms_portal_access';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'loginId',
        'roleId',
        'isActive',
        'grantedBy',
        'grantedAt',
        'revokedBy',
        'revokedAt',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'loginId' => 'integer',
            'roleId' => 'integer',
            'isActive' => 'boolean',
            'grantedBy' => 'integer',
            'grantedAt' => 'datetime',
            'revokedBy' => 'integer',
            'revokedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function loginUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'loginId', 'loginId');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(SysRole::class, 'roleId', 'roleId');
    }

    public function grantedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grantedBy', 'loginId');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('isActive', 1);
    }

    public function scopeForLogin(Builder $query, int $loginId): Builder
    {
        return $query->where('loginId', $loginId);
    }

    public function scopeForRoleId(Builder $query, int $roleId): Builder
    {
        return $query->where('roleId', $roleId);
    }
}
