<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Hrms;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces RBAC using doc-style slugs mapped in config/hrms_abilities.php → sys_permissions + CRUD flags.
 * Session auth: uses the authenticated user (JWT is not used in this app).
 */
final class EnsureHrmsAbility
{
    /**
     * @param  \Closure(Request): (Response)  $next
     * @param  string  ...$abilities  One or more slugs; user must pass all (AND).
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(401, 'Unauthenticated.');
        }

        foreach ($abilities as $slug) {
            $slug = trim($slug);
            if ($slug === '') {
                continue;
            }
            if (! Hrms::ability($user, $slug)) {
                abort(403, 'Forbidden.');
            }
        }

        return $next($request);
    }
}
