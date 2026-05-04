<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\CustomAuthenticate;
use App\Http\Middleware\LoadUserRoles;
use App\Http\Middleware\PreventLoginPageCaching;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Resources\Dashboard\Pages\Dashboard;
use App\Filament\Auth\Pages\Login as CustomLogin;
use App\Filament\Auth\Http\Responses\LoginResponse as CustomLoginResponse;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(CustomLogin::class)
            ->navigation(false)
            ->profile(\App\Filament\Resources\Profiles\Pages\Profile::class)
            ->favicon(asset('images/navttcfavicon.png'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->maxContentWidth(Width::Full)
            ->homeUrl('/admin/dashboard')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Auth/Pages'), for: 'App\Filament\Auth\Pages')
            ->pages([
                Dashboard::class,
                \App\Filament\Resources\Dashboard\Pages\DashboardDetails::class,
                \App\Filament\Resources\Profiles\Pages\Profile::class,
                \App\Filament\Resources\Settings\Pages\Settings::class,
                \App\Filament\Resources\SmtpSetup\Pages\SmtpSetup::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                PreventLoginPageCaching::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                CustomAuthenticate::class,
                \App\Http\Middleware\EnsureEmailVerified::class,
                LoadUserRoles::class,
            ]);
    }

    public function boot(): void
    {
        // Register custom LoginResponse to always redirect to dashboard
        $this->app->bind(
            \Filament\Auth\Http\Responses\Contracts\LoginResponse::class,
            CustomLoginResponse::class
        );

        // Register custom theme styles
        FilamentView::registerRenderHook(
            PanelsRenderHook::STYLES_AFTER,
            fn (): string => view('filament.custom-styles')->render(),
        );

        // Register custom theme scripts
        FilamentView::registerRenderHook(
            PanelsRenderHook::SCRIPTS_AFTER,
            fn (): string => view('filament.custom-scripts')->render(),
        );
    }
}
