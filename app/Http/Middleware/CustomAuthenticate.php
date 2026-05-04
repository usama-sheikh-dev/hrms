<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Http\Request;

class CustomAuthenticate extends FilamentAuthenticate
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo($request): ?string
    {
        // Check if the request expects JSON, avoid setting flash messages for API responses
        if ($request->expectsJson()) {
            return null;
        }

        // Set a flash message for session expiration
        if (session()->isStarted()) {
            session()->flash('session_expired', true);
        }

        // Return the login route (Filament will handle the actual redirect)
        return route('filament.admin.auth.login');
    }
}

