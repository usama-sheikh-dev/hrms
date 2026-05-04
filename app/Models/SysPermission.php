<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SysPermission extends Model
{
    use HasFactory;

    protected $table = 'sys_permissions';

    protected $primaryKey = 'permissionId';

    public $timestamps = true;

    protected $fillable = [
        'systemId',
        'permissionName',
        'permissionCode',
        'resourceType',
        'resourcePath',
        'parentPermissionId',
        'description',
        'displayOrder',
        'isActive',
    ];

    protected $casts = [
        'permissionId' => 'integer',
        'systemId' => 'integer',
        'parentPermissionId' => 'integer',
        'displayOrder' => 'integer',
        'isActive' => 'boolean',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Resource types enum.
     */
    const RESOURCE_TYPE_PAGE = 'page';
    const RESOURCE_TYPE_MODULE = 'module';
    const RESOURCE_TYPE_FEATURE = 'feature';
    const RESOURCE_TYPE_DATA = 'data';
    const RESOURCE_TYPE_FIELD = 'field';

    /**
     * Get the system that owns this permission.
     */
    public function system(): BelongsTo
    {
        return $this->belongsTo(SysSystem::class, 'systemId', 'systemId');
    }

    /**
     * Get the parent permission (if this permission has a parent).
     */
    public function parentPermission(): BelongsTo
    {
        return $this->belongsTo(SysPermission::class, 'parentPermissionId', 'permissionId');
    }

    /**
     * Get child permissions (permissions that have this permission as parent).
     */
    public function childPermissions(): HasMany
    {
        return $this->hasMany(SysPermission::class, 'parentPermissionId', 'permissionId');
    }

    /**
     * Get all role-permission assignments for this permission.
     */
    public function rolePermissions(): HasMany
    {
        return $this->hasMany(SysRolePermission::class, 'permissionId', 'permissionId');
    }

    /**
     * Get all user-permission assignments for this permission.
     */
    public function userPermissions(): HasMany
    {
        return $this->hasMany(SysUserPermission::class, 'permissionId', 'permissionId');
    }

    /**
     * Get all roles that have this permission (through role_permissions).
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            SysRole::class,
            'sys_role_permissions',
            'permissionId',
            'roleId'
        )->withPivot(['canCreate', 'canRead', 'canUpdate', 'canDelete', 'conditions', 'isActive'])
          ->wherePivot('isActive', 1);
    }

    /**
     * Scope to get only active permissions.
     */
    public function scopeActive($query)
    {
        return $query->where('isActive', 1);
    }

    /**
     * Scope to get permissions for a specific system.
     */
    public function scopeForSystem($query, int $systemId)
    {
        return $query->where('systemId', $systemId);
    }

    /**
     * Scope to get permissions by resource type.
     */
    public function scopeByResourceType($query, string $resourceType)
    {
        return $query->where('resourceType', $resourceType);
    }
}
