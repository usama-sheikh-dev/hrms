<?php

namespace App\Filament\Auth\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse | Redirector
    {
        // Always redirect to the dashboard after login (do not use "intended" URL).
        // This prevents redirecting to a previously visited protected URL from a prior session.
        $panel = Filament::getCurrentPanel();

        $dashboardUrl = \App\Filament\Resources\Dashboard\Pages\Dashboard::getUrl([], true, $panel->getId());

        // Clear any previously stored intended URL to avoid unexpected navigation.
        $request->session()->forget('url.intended');

        return redirect()->to($dashboardUrl);
    }
}

