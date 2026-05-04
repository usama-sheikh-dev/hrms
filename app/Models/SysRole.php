<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SysRole extends Model
{
    use HasFactory;

    protected $table = 'sys_roles';

    protected $primaryKey = 'roleId';

    public $timestamps = true;

    protected $fillable = [
        'systemId',
        'roleName',
        'roleCode',
        'description',
        'parentRoleId',
        'isSystemRole',
        'displayOrder',
        'isActive',
    ];

    protected $casts = [
        'roleId' => 'integer',
        'systemId' => 'integer',
        'parentRoleId' => 'integer',
        'isSystemRole' => 'boolean',
        'displayOrder' => 'integer',
        'isActive' => 'boolean',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the system that owns this role.
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(SysSystem::class, 'systemId', 'systemId');
    }

    /**
     * Get the parent role (if this role has a parent).
     */
    public function parentRole(): BelongsTo
    {
        return $this->belongsTo(SysRole::class, 'parentRoleId', 'roleId');
    }

    /**
     * Get child roles (roles that have this role as parent).
     */
    public function childRoles(): HasMany
    {
        return $this->hasMany(SysRole::class, 'parentRoleId', 'roleId');
    }

    /**
     * Get all user-role assignments for this role.
     */
    public function userRoles(): HasMany
    {
        return $this->hasMany(SysUserRole::class, 'roleId', 'roleId');
    }

    /**
     * Get all role-permission assignments for this role.
     */
    public function rolePermissions(): HasMany
    {
        return $this->hasMany(SysRolePermission::class, 'roleId', 'roleId');
    }

    /**
     * Get all permissions for this role (through role_permissions).
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            SysPermission::class,
            'sys_role_permissions',
            'roleId',
            'permissionId'
        )->withPivot(['canCreate', 'canRead', 'canUpdate', 'canDelete', 'conditions', 'isActive'])
          ->wherePivot('isActive', 1);
    }

    /**
     * Scope to get only active roles.
     */
    public function scopeActive($query)
    {
        return $query->where('isActive', 1);
    }

    /**
     * Scope to get roles for a specific system.
     */
    public function scopeForSystem($query, int $systemId)
    {
        return $query->where('systemId', $systemId);
    }

    /**
     * Check if this is a system role (cannot be deleted).
     */
    public function isSystemRole(): bool
    {
        return (bool) $this->isSystemRole;
    }
}
