<?php

namespace App\Http\Controllers;

use App\Enums\NvqfSsoIntent;
use App\Models\NvqfSsoToken;
use App\Models\User;
use App\Services\Nvqf\NvqfSsoAuthorizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Completes inbound SSO on HRMS (/sso/consume?token=...).
 */
class NvqfSsoConsumeController extends Controller
{
    public function __invoke(Request $request, NvqfSsoAuthorizationService $ssoAuth): RedirectResponse
    {
        abort_unless(config('nvqf_sso.enabled'), 404);

        $token = $request->query('token');
        if (! is_string($token) || $token === '') {
            return $this->fail('missing_token');
        }

        $hash = hash('sha256', $token);
        $consumerSlug = $ssoAuth->consumerSlug();

        $record = DB::transaction(function () use ($hash, $consumerSlug) {
            $row = NvqfSsoToken::query()
                ->where('token_hash', $hash)
                ->whereNull('consumed_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                return null;
            }

            if (trim((string) $row->target_slug) !== trim($consumerSlug)) {
                return false;
            }

            $row->forceFill(['consumed_at' => now()])->save();

            return $row;
        });

        if ($record === false) {
            return $this->fail('slug_mismatch', [
                'expected_consumer_slug' => $consumerSlug,
            ]);
        }

        if ($record === null) {
            return $this->fail($this->diagnoseMissingToken($hash));
        }

        $user = User::query()->where('loginId', $record->login_id)->first();

        if ($user === null) {
            return $this->fail('login_not_found', ['login_id' => $record->login_id]);
        }

        $intentValue = filled($record->sso_intent ?? null)
            ? (string) $record->sso_intent
            : NvqfSsoIntent::AdminPortal->value;
        $intent = NvqfSsoIntent::tryFrom($intentValue) ?? NvqfSsoIntent::AdminPortal;

        $consumerSystemId = $ssoAuth->consumerSystemId();

        if ($intent === NvqfSsoIntent::RoleBased) {
            if (! $ssoAuth->userHasActiveRolesOnSystem($user, $consumerSystemId)) {
                Log::warning('NVQF SSO consume denied — no active role on HRMS', [
                    'login_id' => $record->login_id,
                    'sso_intent' => $intent->value,
                    'consumer_system_id' => $consumerSystemId,
                ]);

                return redirect()->route('filament.admin.auth.login')
                    ->with('sso_error', __('Single sign-on requires an active role on this system. Please sign in manually or contact your administrator.'));
            }
        } elseif (! $ssoAuth->userHasAdminRolesOnSystem($user, $consumerSystemId)) {
            Log::warning('NVQF SSO consume denied — no HRMS admin role', [
                'login_id' => $record->login_id,
                'sso_intent' => $intent->value,
                'consumer_system_id' => $consumerSystemId,
            ]);

            return redirect()->route('filament.admin.auth.login')
                ->with('sso_error', __('Single sign-on requires admin access on Human Resource Management System. Please sign in manually or contact your administrator.'));
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        Log::info('NVQF SSO consume success', [
            'login_id' => $record->login_id,
            'sso_intent' => $intent->value,
            'target_slug' => $record->target_slug,
        ]);

        return redirect()->to($ssoAuth->postLoginRedirectUrl());
    }

    private function fail(string $reason, array $context = []): RedirectResponse
    {
        Log::warning('NVQF SSO consume failed', array_merge(['reason' => $reason], $context));

        $message = 'Invalid or expired single sign-on link. Please sign in manually.';

        if (config('app.debug')) {
            $message = match ($reason) {
                'slug_mismatch' => 'SSO token target_slug does not match this app row in tbl_nvqf_systems (check system_id and slug for HRMS).',
                'token_not_found' => 'SSO token not found — confirm HRMS uses the same DB as registry and tbl_nvqf_sso_tokens exists.',
                'token_expired' => 'SSO token expired. Open the system again from Registry → All Systems.',
                'token_already_used' => 'This SSO link was already used. Open a fresh link from Registry.',
                'login_not_found' => 'No user in login for this token.',
                'missing_token' => 'SSO URL had no token query parameter.',
                default => $message.' ['.$reason.']',
            };
        }

        return redirect()->route('filament.admin.auth.login')
            ->with('sso_error', $message);
    }

    private function diagnoseMissingToken(string $hash): string
    {
        $row = NvqfSsoToken::query()->where('token_hash', $hash)->first();

        if ($row === null) {
            return 'token_not_found';
        }

        if ($row->consumed_at !== null) {
            return 'token_already_used';
        }

        if ($row->expires_at !== null && $row->expires_at->lte(now())) {
            return 'token_expired';
        }

        return 'token_not_found';
    }
}
