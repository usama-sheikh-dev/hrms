<?php

declare(strict_types=1);

namespace App\Filament\Resources\Dashboard\Pages;

use App\Support\Hrms;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class Dashboard extends Page
{
    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.resources.dashboard.dashboard-switcher';

    protected static string $routePath = 'dashboard';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return Hrms::mayLoginToPanel($user);
    }
}
