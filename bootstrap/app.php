<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Ensure Artisan discovers custom command classes in app/Console/Commands
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware) {
        // Livewire signed upload URLs fail (401) behind HTTPS reverse proxies
        // unless Laravel trusts X-Forwarded-* headers from the proxy.
        $middleware->trustProxies(at: '*');

        // Add middleware to handle large upload errors (413)
        $middleware->web(append: [
            \App\Http\Middleware\HandleLargeUploadErrors::class,
        ]);

        $middleware->alias([
            'hrms.ability' => \App\Http\Middleware\EnsureHrmsAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
