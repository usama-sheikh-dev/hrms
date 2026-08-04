<?php

namespace App\Traits;

use App\Models\SysRole;
use App\Models\SysUserPermission;
use App\Models\SysUserRole;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Custom HasRoles trait that works with sys_user_roles table
 * Supports multi-system RBAC with scope-based permissions
 */
trait HasUserRoles
{
    /**
     * Per-request memoization for HRMS / multi-system checks (same User instance per HTTP request).
     *
     * @var array<string, Collection>
     */
    private array $memoAllPermissionsForSystem = [];

    /** @var array<string, bool> */
    private array $memoHasPermissionInSystem = [];

    /** @var array<string, bool> */
    private array $memoHasRoleInSystem = [];

    public const SYSTEM_ID_REGISTRY = 1;

    public const SYSTEM_ID_REGISTRATION = 2;

    public const SYSTEM_ID_QDS = 3;

    public const SYSTEM_ID_AMS = 4;

    public const SYSTEM_ID_HRMS = 8;

    /**
     * Fallback system ID for RBAC when user-specific system is unavailable.
     */
    const DEFAULT_RBAC_SYSTEM_ID = 8;

    /**
     * Resolve system ID for RBAC checks.
     */
    protected function getRbacSystemId(): int
    {
        $userSystemId = (int) ($this->systemId ?? 0);
        if ($userSystemId > 0) {
            return $userSystemId;
        }

        $configuredSystemId = (int) config('hrms.system_id', self::DEFAULT_RBAC_SYSTEM_ID);

        return $configuredSystemId > 0 ? $configuredSystemId : self::DEFAULT_RBAC_SYSTEM_ID;
    }

    /**
     * Expand role codes so legacy INST_REG_* checks also match AMS_* roles (RBAC codes unchanged).
     */
    protected function expandRoleAliases(string $role): array
    {
        $aliases = [
            'INST_REG_INST_USER' => ['INST_REG_INST_USER', 'AMS_INST_USER'],
            'AMS_INST_USER' => ['AMS_INST_USER', 'INST_REG_INST_USER'],
            'INST_REG_CONVENOR' => ['INST_REG_CONVENOR', 'AMS_CONVENOR'],
            'AMS_CONVENOR' => ['AMS_CONVENOR', 'INST_REG_CONVENOR'],
            'INST_REG_ASSESSOR' => ['INST_REG_ASSESSOR', 'AMS_ASSESSOR'],
            'AMS_ASSESSOR' => ['AMS_ASSESSOR', 'INST_REG_ASSESSOR'],
        ];

        return $aliases[$role] ?? [$role];
    }

    /**
     * A user may have multiple roles for the resolved RBAC system.
     */
    public function roles(): HasMany
    {
        $systemId = $this->getRbacSystemId();

        return $this->hasMany(
            SysUserRole::class,
            'uid',
            'loginId'
        )->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($query) {
                $query->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            });
    }

    /**
     * Get all active roles for this user (returns SysRole models).
     */
    public function getRoles(): Collection
    {
        return $this->roles()
            ->with('role')
            ->get()
            ->pluck('role')
            ->filter()
            ->unique('roleId');
    }

    /**
     * Check if user has a specific role.
     * Supports checking by roleCode, roleName, or roleId.
     * Optimized to use loaded relationship if available to prevent N+1 queries.
     *
     * @param  string|int|array  $role  - Role code, name, ID, or array of these
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     */
    public function hasRole($role, ?string $scopeType = null, ?int $scopeId = null): bool
    {
        if ($this->relationLoaded('roles') && $scopeType === null && $scopeId === null) {
            foreach ($this->roles as $userRole) {
                if (! $this->sysUserRoleAssignmentIsCurrentlyActive($userRole)) {
                    continue;
                }
                if ($this->loadedSysUserRoleMatchesTarget($userRole, $role)) {
                    return true;
                }
            }

            // Do not return false here: PHP comparisons can disagree with DB collation on roleCode;
            // fall through so the query below remains the source of truth for non-matches.
        }

        $systemId = $this->getRbacSystemId();

        $query = $this->roles()
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($q) {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            });

        // Apply scope filters if provided
        if ($scopeType !== null) {
            $query->where('scopeType', $scopeType);
        }
        if ($scopeId !== null) {
            $query->where('scopeId', $scopeId);
        }

        $query->whereHas('role', function ($q) use ($role) {
            if (is_string($role)) {
                $roleAliases = $this->expandRoleAliases($role);

                // Check by roleCode or roleName
                $q->where(function ($subQ) use ($roleAliases, $role) {
                    $subQ->whereIn('roleCode', $roleAliases)
                        ->orWhere('roleName', $role);
                });
            } elseif (is_int($role)) {
                // Check by roleId
                $q->where('roleId', $role);
            } elseif (is_array($role)) {
                // Check multiple roles
                $q->where(function ($subQ) use ($role) {
                    foreach ($role as $r) {
                        if (is_string($r)) {
                            $roleAliases = $this->expandRoleAliases($r);

                            $subQ->orWhere(function ($sq) use ($r, $roleAliases) {
                                $sq->whereIn('roleCode', $roleAliases)
                                    ->orWhere('roleName', $r);
                            });
                        } elseif (is_int($r)) {
                            $subQ->orWhere('roleId', $r);
                        }
                    }
                });
            }
        });

        return $query->exists();
    }

    /**
     * Check if user has any of the given roles.
     * Optimized to use loaded relationship if available to prevent N+1 queries.
     *
     * @param  array  $roles  - Array of role codes, names, or IDs
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     */
    public function hasAnyRole(array $roles, ?string $scopeType = null, ?int $scopeId = null): bool
    {
        return $this->hasRole($roles, $scopeType, $scopeId);
    }

    /**
     * Check if user has all of the given roles.
     *
     * @param  array  $roles  - Array of role codes, names, or IDs
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     */
    public function hasAllRoles(array $roles, ?string $scopeType = null, ?int $scopeId = null): bool
    {
        $userRoles = $this->getRoles();

        foreach ($roles as $role) {
            $found = false;
            if (is_string($role)) {
                $roleAliases = $this->expandRoleAliases($role);

                $found = $userRoles->contains(function ($userRole) use ($role, $roleAliases) {
                    return in_array($userRole->roleCode, $roleAliases, true) || $userRole->roleName === $role;
                });
            } elseif (is_int($role)) {
                $found = $userRoles->contains('roleId', $role);
            }

            if (! $found) {
                return false;
            }
        }

        return true;
    }

    /**
     * Assign a role to the user.
     *
     * @param  string|int|SysRole  $role  - Role code, name, ID, or SysRole instance
     * @param  string|null  $scopeType  - Scope type (global, tevta, qab, institute, region, etc.)
     * @param  int|null  $scopeId  - Scope ID (TEVTA ID, QAB ID, Institute ID, etc.)
     * @param  int|null  $assignedBy  - User ID who assigned this role
     * @param  \DateTime|null  $expiresAt  - Optional expiration date
     * @return $this
     */
    public function assignRole($role, ?string $scopeType = 'global', ?int $scopeId = null, ?int $assignedBy = null, ?\DateTime $expiresAt = null)
    {
        $systemId = $this->getRbacSystemId();

        // Resolve role to SysRole instance
        if (is_string($role)) {
            $roleAliases = $this->expandRoleAliases($role);

            $roleModel = SysRole::where('systemId', $systemId)
                ->where(function ($q) use ($role, $roleAliases) {
                    $q->whereIn('roleCode', $roleAliases)
                        ->orWhere('roleName', $role);
                })
                ->first();
        } elseif (is_int($role)) {
            $roleModel = SysRole::where('systemId', $systemId)
                ->where('roleId', $role)
                ->first();
        } else {
            $roleModel = $role;
        }

        if (! $roleModel) {
            throw new \InvalidArgumentException('Role not found: '.(is_string($role) || is_int($role) ? $role : 'invalid'));
        }

        // Check if user already has this role with same scope
        $existing = SysUserRole::where('uid', $this->loginId)
            ->where('roleId', $roleModel->roleId)
            ->where('systemId', $systemId)
            ->where('scopeType', $scopeType)
            ->where('scopeId', $scopeId)
            ->first();

        if (! $existing) {
            SysUserRole::create([
                'uid' => $this->loginId,
                'roleId' => $roleModel->roleId,
                'systemId' => $systemId,
                'scopeType' => $scopeType ?? 'global',
                'scopeId' => $scopeId,
                'assignedBy' => $assignedBy ?? $this->loginId,
                'assignedAt' => now(),
                'expiresAt' => $expiresAt,
                'isActive' => 1,
            ]);
        } else {
            // Reactivate if it was deactivated (e.g. by syncRoles before re-assigning)
            $existing->update(['isActive' => 1]);
        }

        return $this;
    }

    /**
     * Remove a role from the user.
     *
     * @param  string|int|SysRole  $role  - Role code, name, ID, or SysRole instance
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     * @return $this
     */
    public function removeRole($role, ?string $scopeType = null, ?int $scopeId = null)
    {
        $systemId = $this->getRbacSystemId();

        // Resolve role to roleId
        $roleId = null;
        if (is_string($role)) {
            $roleAliases = $this->expandRoleAliases($role);

            $roleModel = SysRole::where('systemId', $systemId)
                ->where(function ($q) use ($role, $roleAliases) {
                    $q->whereIn('roleCode', $roleAliases)
                        ->orWhere('roleName', $role);
                })
                ->first();
            $roleId = $roleModel?->roleId;
        } elseif (is_int($role)) {
            $roleId = $role;
        } elseif ($role instanceof SysRole) {
            $roleId = $role->roleId;
        }

        if ($roleId) {
            $query = SysUserRole::where('uid', $this->loginId)
                ->where('roleId', $roleId)
                ->where('systemId', $systemId);

            if ($scopeType !== null) {
                $query->where('scopeType', $scopeType);
            }
            if ($scopeId !== null) {
                $query->where('scopeId', $scopeId);
            }

            $query->update(['isActive' => 0]);
        }

        return $this;
    }

    /**
     * Sync roles for the user (removes all existing and assigns new ones).
     *
     * @param  array  $roles  - Array of role codes, names, IDs, or SysRole instances
     * @param  string|null  $scopeType  - Scope type for all roles
     * @param  int|null  $scopeId  - Scope ID for all roles
     * @return $this
     */
    public function syncRoles(array $roles, ?string $scopeType = 'global', ?int $scopeId = null)
    {
        $systemId = $this->getRbacSystemId();

        // Deactivate all existing roles for this system and scope
        SysUserRole::where('uid', $this->loginId)
            ->where('systemId', $systemId)
            ->where('scopeType', $scopeType)
            ->where('scopeId', $scopeId)
            ->update(['isActive' => 0]);

        // Assign new roles
        foreach ($roles as $role) {
            $this->assignRole($role, $scopeType, $scopeId);
        }

        return $this;
    }

    /**
     * Get all permissions for the user through roles.
     *
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     */
    public function getPermissionsViaRoles(?string $scopeType = null, ?int $scopeId = null): Collection
    {
        $systemId = $this->getRbacSystemId();

        $query = $this->roles()
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($q) {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            });

        if ($scopeType !== null) {
            $query->where('scopeType', $scopeType);
        }
        if ($scopeId !== null) {
            $query->where('scopeId', $scopeId);
        }

        $userRoles = $query->with(['role.permissions'])->get();

        $permissions = collect();
        foreach ($userRoles as $userRole) {
            if ($userRole->role && $userRole->role->permissions) {
                $permissions = $permissions->merge($userRole->role->permissions);
            }
        }

        return $permissions->unique('permissionId');
    }

    /**
     * Get direct user permissions (not through roles).
     *
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     */
    public function getDirectPermissions(?string $scopeType = null, ?int $scopeId = null): Collection
    {
        $systemId = $this->getRbacSystemId();

        $query = SysUserPermission::where('uid', $this->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($q) {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            });

        if ($scopeType !== null) {
            $query->where('scopeType', $scopeType);
        }
        if ($scopeId !== null) {
            $query->where('scopeId', $scopeId);
        }

        return $query->with('permission')->get()->pluck('permission')->filter();
    }

    /**
     * Get all permissions for the user (role-based + direct).
     *
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     */
    public function getAllPermissions(?string $scopeType = null, ?int $scopeId = null): Collection
    {
        $rolePermissions = $this->getPermissionsViaRoles($scopeType, $scopeId);
        $directPermissions = $this->getDirectPermissions($scopeType, $scopeId);

        return $rolePermissions->merge($directPermissions)->unique('permissionId');
    }

    /**
     * Check if user has a specific permission.
     * Checks both role-based and direct permissions.
     *
     * @param  string  $permission  - Permission code or name
     * @param  string|null  $scopeType  - Optional scope type filter
     * @param  int|null  $scopeId  - Optional scope ID filter
     * @param  string|null  $operation  - Optional operation (create, read, update, delete)
     */
    public function hasPermission(string $permission, ?string $scopeType = null, ?int $scopeId = null, ?string $operation = null): bool
    {
        $systemId = $this->getRbacSystemId();
        $permissions = $this->getAllPermissions($scopeType, $scopeId);

        $hasPermission = $permissions->contains(function ($perm) use ($permission) {
            return $perm->permissionCode === $permission || $perm->permissionName === $permission;
        });

        if (! $hasPermission) {
            return false;
        }

        // If operation is specified, check CRUD flags
        if ($operation !== null) {
            // Check role-based permissions
            $rolePermissions = $this->roles()
                ->where('systemId', $systemId)
                ->where('isActive', 1)
                ->whereHas('role.permissions', function ($q) use ($permission) {
                    $q->where('permissionCode', $permission)
                        ->orWhere('permissionName', $permission);
                })
                ->with(['role.rolePermissions' => function ($q) use ($permission) {
                    $q->whereHas('permission', function ($sq) use ($permission) {
                        $sq->where('permissionCode', $permission)
                            ->orWhere('permissionName', $permission);
                    });
                }])
                ->get();

            foreach ($rolePermissions as $userRole) {
                foreach ($userRole->role->rolePermissions as $rolePerm) {
                    $canDo = match ($operation) {
                        'create' => $rolePerm->canCreate,
                        'read' => $rolePerm->canRead,
                        'update' => $rolePerm->canUpdate,
                        'delete' => $rolePerm->canDelete,
                        default => true,
                    };
                    if ($canDo) {
                        return true;
                    }
                }
            }

            // Check direct permissions
            $directPerms = SysUserPermission::where('uid', $this->loginId)
                ->where('systemId', $systemId)
                ->where('isActive', 1)
                ->whereHas('permission', function ($q) use ($permission) {
                    $q->where('permissionCode', $permission)
                        ->orWhere('permissionName', $permission);
                })
                ->get();

            foreach ($directPerms as $directPerm) {
                $canDo = match ($operation) {
                    'create' => $directPerm->canCreate,
                    'read' => $directPerm->canRead,
                    'update' => $directPerm->canUpdate,
                    'delete' => $directPerm->canDelete,
                    default => true,
                };
                if ($canDo) {
                    return true;
                }
            }

            return false;
        }

        return true;
    }

    /**
     * Whether the user has a role assignment for a specific RBAC system (e.g. HRMS systemId 8).
     */
    public function hasRoleInSystem(string|int|array $role, int $systemId, ?string $scopeType = null, ?int $scopeId = null): bool
    {
        $memoKey = 'hrins:'.$this->loginId.':'.md5(serialize([$role, $systemId, $scopeType, $scopeId]));
        if (\array_key_exists($memoKey, $this->memoHasRoleInSystem)) {
            return $this->memoHasRoleInSystem[$memoKey];
        }

        $result = $this->evaluateHasRoleInSystem($role, $systemId, $scopeType, $scopeId);
        $this->memoHasRoleInSystem[$memoKey] = $result;

        return $result;
    }

    private function evaluateHasRoleInSystem(string|int|array $role, int $systemId, ?string $scopeType, ?int $scopeId): bool
    {
        $query = SysUserRole::query()
            ->where('uid', $this->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($q) {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            });

        if ($scopeType !== null) {
            $query->where('scopeType', $scopeType);
        }
        if ($scopeId !== null) {
            $query->where('scopeId', $scopeId);
        }

        $query->whereHas('role', function ($q) use ($role) {
            if (is_string($role)) {
                $roleAliases = $this->expandRoleAliases($role);
                $q->where(function ($subQ) use ($roleAliases, $role) {
                    $subQ->whereIn('roleCode', $roleAliases)
                        ->orWhere('roleName', $role);
                });
            } elseif (is_int($role)) {
                $q->where('roleId', $role);
            } elseif (is_array($role)) {
                $q->where(function ($subQ) use ($role) {
                    foreach ($role as $r) {
                        if (is_string($r)) {
                            $roleAliases = $this->expandRoleAliases($r);
                            $subQ->orWhere(function ($sq) use ($r, $roleAliases) {
                                $sq->whereIn('roleCode', $roleAliases)
                                    ->orWhere('roleName', $r);
                            });
                        } elseif (is_int($r)) {
                            $subQ->orWhere('roleId', $r);
                        }
                    }
                });
            }
        });

        return $query->exists();
    }

    /**
     * Permissions for the user scoped to a specific systemId (role-based + direct).
     */
    public function getAllPermissionsForSystem(int $systemId, ?string $scopeType = null, ?int $scopeId = null): Collection
    {
        $memoKey = 'gapfs:'.$this->loginId.':'.$systemId.':'.($scopeType ?? '').':'.($scopeId ?? '');
        if (\array_key_exists($memoKey, $this->memoAllPermissionsForSystem)) {
            return $this->memoAllPermissionsForSystem[$memoKey];
        }

        $query = SysUserRole::where('uid', $this->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($q) {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            });

        if ($scopeType !== null) {
            $query->where('scopeType', $scopeType);
        }
        if ($scopeId !== null) {
            $query->where('scopeId', $scopeId);
        }

        $userRoles = $query->with(['role.permissions'])->get();

        $permissions = collect();
        foreach ($userRoles as $userRole) {
            if ($userRole->role && $userRole->role->permissions) {
                $permissions = $permissions->merge($userRole->role->permissions);
            }
        }

        $directQuery = SysUserPermission::where('uid', $this->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($q) {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            });

        if ($scopeType !== null) {
            $directQuery->where('scopeType', $scopeType);
        }
        if ($scopeId !== null) {
            $directQuery->where('scopeId', $scopeId);
        }

        $directPermissions = $directQuery->with('permission')->get()->pluck('permission')->filter();

        $merged = $permissions->merge($directPermissions)->unique('permissionId');
        $this->memoAllPermissionsForSystem[$memoKey] = $merged;

        return $merged;
    }

    /**
     * Like hasPermission(), but for a fixed systemId (e.g. HRMS permissions while login.systemId is another system).
     */
    public function hasPermissionInSystem(
        string $permission,
        int $systemId,
        ?string $scopeType = null,
        ?int $scopeId = null,
        ?string $operation = null
    ): bool {
        $memoKey = 'hpis:'.$this->loginId.':'.$permission.':'.$systemId.':'.($scopeType ?? '').':'.($scopeId ?? '').':'.($operation ?? '');
        if (\array_key_exists($memoKey, $this->memoHasPermissionInSystem)) {
            return $this->memoHasPermissionInSystem[$memoKey];
        }

        $result = $this->evaluateHasPermissionInSystem($permission, $systemId, $scopeType, $scopeId, $operation);
        $this->memoHasPermissionInSystem[$memoKey] = $result;

        return $result;
    }

    private function evaluateHasPermissionInSystem(
        string $permission,
        int $systemId,
        ?string $scopeType,
        ?int $scopeId,
        ?string $operation
    ): bool {
        $permissions = $this->getAllPermissionsForSystem($systemId, $scopeType, $scopeId);

        $hasPermission = $permissions->contains(function ($perm) use ($permission) {
            return $perm->permissionCode === $permission || $perm->permissionName === $permission;
        });

        if (! $hasPermission) {
            return false;
        }

        if ($operation === null) {
            return true;
        }

        $rolePermissions = SysUserRole::where('uid', $this->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($q) {
                $q->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            })
            ->when($scopeType !== null, fn ($q) => $q->where('scopeType', $scopeType))
            ->when($scopeId !== null, fn ($q) => $q->where('scopeId', $scopeId))
            ->whereHas('role.permissions', function ($q) use ($permission) {
                $q->where('permissionCode', $permission)
                    ->orWhere('permissionName', $permission);
            })
            ->with(['role.rolePermissions' => function ($q) use ($permission) {
                $q->whereHas('permission', function ($sq) use ($permission) {
                    $sq->where('permissionCode', $permission)
                        ->orWhere('permissionName', $permission);
                });
            }])
            ->get();

        foreach ($rolePermissions as $userRole) {
            foreach ($userRole->role->rolePermissions as $rolePerm) {
                $canDo = match ($operation) {
                    'create' => $rolePerm->canCreate,
                    'read' => $rolePerm->canRead,
                    'update' => $rolePerm->canUpdate,
                    'delete' => $rolePerm->canDelete,
                    default => true,
                };
                if ($canDo) {
                    return true;
                }
            }
        }

        $directPerms = SysUserPermission::where('uid', $this->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->whereHas('permission', function ($q) use ($permission) {
                $q->where('permissionCode', $permission)
                    ->orWhere('permissionName', $permission);
            })
            ->get();

        foreach ($directPerms as $directPerm) {
            $canDo = match ($operation) {
                'create' => $directPerm->canCreate,
                'read' => $directPerm->canRead,
                'update' => $directPerm->canUpdate,
                'delete' => $directPerm->canDelete,
                default => true,
            };
            if ($canDo) {
                return true;
            }
        }

        return false;
    }

    private function sysUserRoleAssignmentIsCurrentlyActive(SysUserRole $userRole): bool
    {
        if (! (bool) $userRole->isActive) {
            return false;
        }
        if ($userRole->expiresAt === null) {
            return true;
        }

        return $userRole->expiresAt->isFuture();
    }

    /**
     * @param  string|int|array<string|int>  $role
     */
    private function loadedSysUserRoleMatchesTarget(SysUserRole $userRole, string|int|array $role): bool
    {
        if (is_array($role)) {
            foreach ($role as $r) {
                if ($this->loadedSysUserRoleMatchesTarget($userRole, $r)) {
                    return true;
                }
            }

            return false;
        }

        $sysRole = $userRole->relationLoaded('role') ? $userRole->getRelation('role') : $userRole->role;
        if (! $sysRole) {
            return false;
        }

        if (is_int($role)) {
            return (int) $sysRole->roleId === $role;
        }

        $roleAliases = $this->expandRoleAliases($role);

        foreach ($roleAliases as $alias) {
            if (strcasecmp((string) $alias, (string) $sysRole->roleCode) === 0) {
                return true;
            }
        }

        return strcasecmp((string) $role, (string) $sysRole->roleName) === 0;
    }
}
