<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SysRolePermission extends Model
{
    use HasFactory;

    protected $table = 'sys_role_permissions';

    protected $primaryKey = 'rolePermissionId';

    public $timestamps = true;

    protected $fillable = [
        'roleId',
        'permissionId',
        'canCreate',
        'canRead',
        'canUpdate',
        'canDelete',
        'conditions',
        'isActive',
    ];

    protected $casts = [
        'rolePermissionId' => 'integer',
        'roleId' => 'integer',
        'permissionId' => 'integer',
        'canCreate' => 'boolean',
        'canRead' => 'boolean',
        'canUpdate' => 'boolean',
        'canDelete' => 'boolean',
        'conditions' => 'array',
        'isActive' => 'boolean',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the role that owns this permission assignment.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(SysRole::class, 'roleId', 'roleId');
    }

    /**
     * Get the permission assigned to this role.
     */
    public function permission(): BelongsTo
    {
        return $this->belongsTo(SysPermission::class, 'permissionId', 'permissionId');
    }

    /**
     * Scope to get only active assignments.
     */
    public function scopeActive($query)
    {
        return $query->where('isActive', 1);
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
}
