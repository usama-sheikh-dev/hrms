<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventLoginPageCaching
{
    /**
     * Prevent the login page from being cached so that after logout
     * the user always gets a fresh page with a valid CSRF token,
     * avoiding the "This page has expired" (419) alert on next login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $loginPath = null;
        try {
            $loginUrl = Filament::getLoginUrl();
            $loginPath = trim(parse_url($loginUrl, PHP_URL_PATH) ?? '', '/');
        } catch (\Throwable) {
            $loginPath = 'admin/login';
        }

        $currentPath = $request->path();

        if ($request->isMethod('GET') && $currentPath === $loginPath) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
