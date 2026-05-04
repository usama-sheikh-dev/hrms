<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to eager load user roles to prevent N+1 query problems.
 * This ensures that when role checks are performed, they use the already-loaded
 * relationship instead of executing separate database queries.
 */
class LoadUserRoles
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Eager load roles for authenticated users
        if (Auth::check()) {
            $user = Auth::user();
            
            // Only load if not already loaded to avoid unnecessary queries
            if ($user && !$user->relationLoaded('roles')) {
                $user->load('roles');
            }
        }
        
        return $next($request);
    }
}


