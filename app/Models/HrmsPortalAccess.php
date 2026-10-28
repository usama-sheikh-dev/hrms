<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Allowlist for OPS (operations) portal access — Admin / Director / AD-I / AD-II.
 * Having the role in sys_user_roles is not enough; an active grant is required.
 */
class HrmsPortalAccess extends Model
{
    protected $table = 'hrms_portal_access';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'loginId',
        'roleCode',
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

    public function scopeForRole(Builder $query, string $roleCode): Builder
    {
        return $query->where('roleCode', $roleCode);
    }
}
