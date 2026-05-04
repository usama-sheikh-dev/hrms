<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SysUserRole extends Model
{
    use HasFactory;

    protected $table = 'sys_user_roles';

    protected $primaryKey = 'userRoleId';

    public $timestamps = true;

    protected $fillable = [
        'uid',
        'roleId',
        'systemId',
        'scopeId',
        'scopeType',
        'assignedBy',
        'assignedAt',
        'expiresAt',
        'isActive',
        'notes',
    ];

    protected $casts = [
        'userRoleId' => 'integer',
        'uid' => 'integer',
        'roleId' => 'integer',
        'systemId' => 'integer',
        'scopeId' => 'integer',
        'assignedBy' => 'integer',
        'assignedAt' => 'datetime',
        'expiresAt' => 'datetime',
        'isActive' => 'boolean',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Scope types enum.
     */
    const SCOPE_GLOBAL = 'global';
    const SCOPE_NAVTTC = 'navttc';
    const SCOPE_TEVTA = 'tevta';
    const SCOPE_QAB = 'qab';
    const SCOPE_INSTITUTE = 'institute';
    const SCOPE_REGION = 'region';
    const SCOPE_CUSTOM = 'custom';

    /**
     * Get the user that has this role (via uid -> login.loginId).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uid', 'loginId');
    }

    /**
     * Get the role assigned to the user.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(SysRole::class, 'roleId', 'roleId');
    }

    /**
     * Get the system this role assignment belongs to.
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(SysSystem::class, 'systemId', 'systemId');
    }

    /**
     * Get the user who assigned this role (via assignedBy -> login.loginId).
     */
    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignedBy', 'loginId');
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
