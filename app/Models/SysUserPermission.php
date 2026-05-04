<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SysUserPermission extends Model
{
    use HasFactory;

    protected $table = 'sys_user_permissions';

    protected $primaryKey = 'userPermissionId';

    public $timestamps = true;

    protected $fillable = [
        'uid',
        'permissionId',
        'systemId',
        'canCreate',
        'canRead',
        'canUpdate',
        'canDelete',
        'scopeId',
        'scopeType',
        'grantedBy',
        'grantedAt',
        'expiresAt',
        'isActive',
        'reason',
    ];

    protected $casts = [
        'userPermissionId' => 'integer',
        'uid' => 'integer',
        'permissionId' => 'integer',
        'systemId' => 'integer',
        'canCreate' => 'boolean',
        'canRead' => 'boolean',
        'canUpdate' => 'boolean',
        'canDelete' => 'boolean',
        'scopeId' => 'integer',
        'grantedBy' => 'integer',
        'grantedAt' => 'datetime',
        'expiresAt' => 'datetime',
        'isActive' => 'boolean',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Scope types enum (same as SysUserRole).
     */
    const SCOPE_GLOBAL = 'global';
    const SCOPE_NAVTTC = 'navttc';
    const SCOPE_TEVTA = 'tevta';
    const SCOPE_QAB = 'qab';
    const SCOPE_INSTITUTE = 'institute';
    const SCOPE_REGION = 'region';
    const SCOPE_CUSTOM = 'custom';

    /**
     * Get the user that has this permission (via uid -> login.loginId).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uid', 'loginId');
    }

    /**
     * Get the permission assigned to the user.
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(SysPermission::class, 'permissionId', 'permissionId');
    }

    /**
     * Get the system this permission assignment belongs to.
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(SysSystem::class, 'systemId', 'systemId');
    }

    /**
     * Get the user who granted this permission (via grantedBy -> login.loginId).
     */
    public function grantedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'grantedBy', 'loginId');
    }

    /**
     * Scope to get only active assignments.
     */
    public function scopeActive($query)
    {
        return $query->where('isActive', 1)
                    ->where(function ($q) {
                        $q->whereNull('expiresAt')
                          ->orWhere('expiresAt', '>', now());
                    });
    }

    /**
     * Scope to get assignments for a specific system.
     */
    public function scopeForSystem($query, int $systemId)
    {
        return $query->where('systemId', $systemId);
    }

    /**
     * Scope to get assignments with a specific scope type.
     */
    public function scopeWithScopeType($query, string $scopeType)
    {
        return $query->where('scopeType', $scopeType);
    }

    /**
     * Scope to get assignments with a specific scope ID.
     */
    public function scopeWithScopeId($query, ?int $scopeId)
    {
        if ($scopeId === null) {
            return $query->whereNull('scopeId');
        }
        return $query->where('scopeId', $scopeId);
    }

    /**
     * Check if this assignment allows create operation.
     */
    public function allowsCreate(): bool
    {
        return (bool) $this->canCreate;
    }

    /**
     * Check if this assignment allows read operation.
     */
    public function allowsRead(): bool
    {
        return (bool) $this->canRead;
    }

    /**
     * Check if this assignment allows update operation.
     */
    public function allowsUpdate(): bool
    {
        return (bool) $this->canUpdate;
    }

    /**
     * Check if this assignment allows delete operation.
     */
    public function allowsDelete(): bool
    {
        return (bool) $this->canDelete;
    }

    /**
     * Check if this assignment is expired.
     */
    public function isExpired(): bool
    {
        return $this->expiresAt && $this->expiresAt->isPast();
    }

    /**
     * Check if this assignment is active and not expired.
     */
    public function isValid(): bool
    {
        return $this->isActive && !$this->isExpired();
    }
}
