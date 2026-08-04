<?php

namespace App\Http\Controllers;

use App\Enums\NvqfSsoIntent;
use App\Enums\NvqfSystemStatus;
use App\Models\NvqfSsoToken;
use App\Models\NvqfSystem;
use App\Models\User;
use App\Services\Nvqf\NvqfSsoAuthorizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Issues one-time SSO tokens from HRMS (header switcher → other NVQF systems).
 */
class NvqfSsoLaunchController extends Controller
{
    public function __invoke(Request $request, NvqfSystem $nvqf_system, NvqfSsoAuthorizationService $ssoAuth): Response
    {
        abort_unless(config('nvqf_sso.enabled'), 404);
        abort_unless(config('nvqf_sso.role_based_launch_enabled'), 404);

        $user = Auth::user();
        abort_unless($user !== null, 403);

        abort_unless($nvqf_system->slug !== NvqfSystem::HRMS_SLUG, 404);

        $intentValue = (string) $request->query(
            'intent',
            config('nvqf-system-switcher.sso_intent', NvqfSsoIntent::RoleBased->value)
        );
        $intent = NvqfSsoIntent::tryFrom($intentValue);

        abort_unless($intent === NvqfSsoIntent::RoleBased, 404);

        abort_unless(
            $nvqf_system->status === NvqfSystemStatus::Active
                && $nvqf_system->is_active
                && $nvqf_system->hasResolvableTargetUrl(true),
            404
        );

        $targetSystemId = $ssoAuth->resolveSystemIdFromSlug($nvqf_system->slug);
        abort_unless(
            $targetSystemId !== null && $ssoAuth->userHasActiveRolesOnSystem($user, $targetSystemId),
            403,
            __('You do not have access on :system.', ['system' => $nvqf_system->name])
        );

        $sourceSystemId = (int) config('hrms.system_id', User::SYSTEM_ID_HRMS);
        $plain = Str::random(48);
        $hash = hash('sha256', $plain);

        NvqfSsoToken::query()->create([
            'token_hash' => $hash,
            'login_id' => $user->getAuthIdentifier(),
            'target_slug' => $nvqf_system->slug,
            'sso_intent' => NvqfSsoIntent::RoleBased->value,
            'source_system_id' => $sourceSystemId,
            'issued_by_login_id' => $user->getAuthIdentifier(),
            'expires_at' => now()->addSeconds((int) config('nvqf_sso.token_ttl_seconds', 120)),
        ]);

        Log::info('NVQF SSO launch', [
            'login_id' => $user->getAuthIdentifier(),
            'target_slug' => $nvqf_system->slug,
            'sso_intent' => NvqfSsoIntent::RoleBased->value,
            'source_system_id' => $sourceSystemId,
        ]);

        $baseUrl = $nvqf_system->resolvedBaseUrlForSsoConsume();
        abort_unless($baseUrl !== '', 404);

        $target = $baseUrl.'/sso/consume?token='.urlencode($plain);

        return response()->view('sso.launch-redirect', [
            'redirectUrl' => $target,
            'systemName' => $nvqf_system->name,
        ]);
    }
}
