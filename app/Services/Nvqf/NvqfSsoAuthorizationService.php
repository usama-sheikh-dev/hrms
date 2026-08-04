<?php

namespace App\Services\Nvqf;

use App\Models\NvqfSystem;
use App\Models\SysRole;
use App\Models\SysUserRole;
use App\Models\User;

class NvqfSsoAuthorizationService
{
    /**
     * @return list<string>
     */
    public function adminRoleCodesForSystem(int $systemId): array
    {
        $configured = NvqfSystem::targetAdminRoleCodesForSystemId($systemId);

        if ($configured !== []) {
            return $configured;
        }

        return SysRole::query()
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->orderBy('roleId')
            ->get()
            ->filter(function (SysRole $role) {
                $code = (string) $role->roleCode;

                return str_contains($code, 'SUPER_ADMIN') || str_ends_with($code, '_ADMIN');
            })
            ->pluck('roleCode')
            ->values()
            ->all();
    }

    public function localAppSystemId(): int
    {
        return (int) config('hrms.system_id', User::SYSTEM_ID_HRMS);
    }

    public function consumerSystemId(): int
    {
        return $this->localAppSystemId();
    }

    public function resolveSystemIdFromSlug(string $slug): ?int
    {
        $slug = trim($slug);

        $fromDb = NvqfSystem::query()->where('slug', $slug)->value('system_id');

        return $fromDb !== null ? (int) $fromDb : null;
    }

    public function userHasAdminRolesOnSystem(User $user, ?int $systemId = null): bool
    {
        $systemId ??= $this->consumerSystemId();
        $roleCodes = $this->adminRoleCodesForSystem($systemId);

        if ($roleCodes === []) {
            return false;
        }

        return SysUserRole::query()
            ->where('uid', $user->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($query) {
                $query->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            })
            ->whereHas('role', function ($query) use ($roleCodes) {
                $query->where('isActive', 1)
                    ->where(function ($sub) use ($roleCodes) {
                        foreach ($roleCodes as $code) {
                            $sub->orWhere('roleCode', $code)->orWhere('roleName', $code);
                        }
                    });
            })
            ->exists();
    }

    public function userHasActiveRolesOnSystem(User $user, int $systemId): bool
    {
        return SysUserRole::query()
            ->where('uid', $user->loginId)
            ->where('systemId', $systemId)
            ->where('isActive', 1)
            ->where(function ($query) {
                $query->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            })
            ->whereHas('role', function ($query) {
                $query->where('isActive', 1);
            })
            ->exists();
    }

    /**
     * @return list<int>
     */
    public function authorizedTargetSystemIdsForUser(User $user): array
    {
        return SysUserRole::query()
            ->where('uid', $user->loginId)
            ->where('isActive', 1)
            ->where(function ($query) {
                $query->whereNull('expiresAt')
                    ->orWhere('expiresAt', '>', now());
            })
            ->whereHas('role', function ($query) {
                $query->where('isActive', 1);
            })
            ->distinct()
            ->pluck('systemId')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function currentAppSystemId(): int
    {
        return $this->localAppSystemId();
    }

    public function consumerSlug(): string
    {
        $slug = NvqfSystem::query()
            ->where('system_id', $this->localAppSystemId())
            ->where('is_active', true)
            ->value('slug');

        if (filled($slug)) {
            return (string) $slug;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        $byUrl = NvqfSystem::query()
            ->whereNotNull('system_id')
            ->where('is_active', true)
            ->get()
            ->first(fn (NvqfSystem $system) => $system->resolvedPublicBaseUrl() === $appUrl);

        if ($byUrl !== null && filled($byUrl->slug)) {
            return (string) $byUrl->slug;
        }

        return NvqfSystem::HRMS_SLUG;
    }

    public function postLoginRedirectUrl(): string
    {
        try {
            $homeUrl = \Filament\Facades\Filament::getPanel('admin')->getHomeUrl();
            if (filled($homeUrl)) {
                return (string) $homeUrl;
            }
        } catch (\Throwable) {
        }

        return '/admin/dashboard';
    }
}
