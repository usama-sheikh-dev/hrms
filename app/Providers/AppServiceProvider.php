<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Queue;
use App\Helpers\RegistrationHelper;
use App\Queue\Connectors\OcrDatabaseConnector;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Removed custom session manager - using Laravel's default file-based sessions
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('visit-mail-send', function () {
            $perSecond = (int) config('visit.mail_rate_per_second', 1);

            return Limit::perSecond($perSecond)->by('visit-mail-smtp');
        });

        // Register custom OCR database queue connector
        $this->app['queue']->addConnector('ocr_database', function () {
            return new OcrDatabaseConnector($this->app['db']);
        });
        
        View::composer(
            [
                'layouts.components.sidebar',
                'filament.resources.dashboard.dashboard-switcher',
            ],
            function ($view) {
                $hasSubmittedApplication = false;
                $hasPendingVisitRecommendations = false;

                if (Auth::check() && Auth::user()?->hasRole('INST_REG_INST_USER')) {
                    $loginId = (int) Auth::id();
                    $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($loginId);
                    // Use institutes.filled_steps as the single source of truth for completion. isFullyComplete expects instituteUserId.
                    $hasSubmittedApplication = false;

                    $iu = Auth::user()->instituteUser;
                    if ($hasSubmittedApplication && $iu && (int) $iu->approve === 1) {
                        $hasPendingVisitRecommendations = null;
                    }
                }

                $view->with('hasSubmittedApplication', $hasSubmittedApplication);
                $view->with('hasPendingVisitRecommendations', $hasPendingVisitRecommendations);
            }
        );
    }
}