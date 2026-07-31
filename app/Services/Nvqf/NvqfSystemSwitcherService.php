<?php

namespace App\Services\Nvqf;

use App\Data\NvqfSystemSwitchTarget;
use App\Enums\NvqfSsoIntent;
use App\Enums\NvqfSystemStatus;
use App\Models\NvqfSystem;
use App\Models\User;
use Illuminate\Support\Collection;

class NvqfSystemSwitcherService
{
    public function __construct(
        private readonly NvqfSsoAuthorizationService $ssoAuth,
    ) {}

    /**
     * @return Collection<int, NvqfSystemSwitchTarget>
     */
    public function switchTargetsFor(?User $user): Collection
    {
        if ($user === null) {
            return collect();
        }

        return once(function () use ($user) {
            $currentSystemId = $this->ssoAuth->currentAppSystemId();
            $authorizedSystemIds = $this->ssoAuth->authorizedTargetSystemIdsForUser($user);

            if ($authorizedSystemIds === []) {
                return collect();
            }

            $useSso = (bool) config('nvqf-system-switcher.use_sso', true)
                && config('nvqf_sso.enabled')
                && config('nvqf_sso.role_based_launch_enabled');
            $ssoIntent = (string) config('nvqf-system-switcher.sso_intent', NvqfSsoIntent::RoleBased->value);

            return NvqfSystem::query()
                ->with('sysSystem')
                ->whereNotNull('system_id')
                ->where('status', NvqfSystemStatus::Active)
                ->where('is_active', true)
                ->whereIn('system_id', $authorizedSystemIds)
                ->where('system_id', '!=', $currentSystemId)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->filter(fn (NvqfSystem $system) => $system->hasResolvableTargetUrl($useSso))
                ->map(function (NvqfSystem $system) use ($useSso, $ssoIntent) {
                    $url = $useSso
                        ? route('nvqf.sso.launch', ['nvqf_system' => $system->slug, 'intent' => $ssoIntent])
                        : (string) $system->resolvedPublicBaseUrl();

                    if ($url === '') {
                        return null;
                    }

                    return new NvqfSystemSwitchTarget(
                        systemId: (int) $system->system_id,
                        slug: $system->slug,
                        name: $system->name,
                        url: $url,
                        usesSso: $useSso,
                    );
                })
                ->filter()
                ->values();
        });
    }
}
