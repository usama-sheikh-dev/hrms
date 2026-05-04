<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SysSystem extends Model
{
    use HasFactory;

    protected $table = 'sys_systems';

    protected $primaryKey = 'systemId';

    public $timestamps = true;

    protected $fillable = [
        'systemName',
        'systemCode',
        'description',
        'portalUrl',
        'status',
        'isMainSystem',
        'displayOrder',
    ];

    protected $casts = [
        'systemId' => 'integer',
        'status' => 'integer',
        'isMainSystem' => 'boolean',
        'displayOrder' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get all roles for this system.
     */
    public function roles(): HasMany
    {
        return $this->hasMany(SysRole::class, 'systemId', 'systemId');
    }

    /**
     * Get all permissions for this system.
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(SysPermission::class, 'systemId', 'systemId');
    }

    /**
     * Get all user roles for this system.
     */
    public function userRoles(): HasMany
    {
        return $this->hasMany(SysUserRole::class, 'systemId', 'systemId');
    }

    /**
     * Get all user permissions for this system.
     */
    public function userPermissions(): HasMany
    {
        return $this->hasMany(SysUserPermission::class, 'systemId', 'systemId');
    }

    /**
     * Get the Institute Registration system (systemId = 2).
     */
    public static function getRegistrationSystem(): ?self
    {
        return static::where('systemCode', 'INST_REG')->first();
    }

    /**
     * Check if this is the Registry system (systemId = 1).
     */
    public function isRegistrySystem(): bool
    {
        return $this->systemId === 1;
    }

    /**
     * Check if this is the Institute Registration system (systemId = 2).
     */
    public function isRegistrationSystem(): bool
    {
        return $this->systemId === 2;
    }
}
