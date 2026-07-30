<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Hrms;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * HRMS panel is only for logins with roles/permissions on the HRMS system (sys_systems.systemId = 8).
 * Other systems (e.g. accreditation systemId 4) may share the login table but must not enter /admin.
 */
final class EnsureHrmsPanelAccess
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('filament.admin.auth.*')) {
            return $next($request);
        }

        $user = Auth::user();

        if ($user && ! Hrms::mayLoginToPanel($user)) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('filament.admin.auth.login')
                ->with('hrms_access_denied', true);
        }

        return $next($request);
    }
}
