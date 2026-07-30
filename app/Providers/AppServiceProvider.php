<?php

namespace App\Providers;

use App\Models\HrmsEmployee;
use App\Observers\HrmsEmployeeObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        HrmsEmployee::observe(HrmsEmployeeObserver::class);

        RateLimiter::for('hrms-mail-send', function () {
            $perSecond = (int) config('hrms_notifications.mail_rate_per_second', 1);

            return Limit::perSecond($perSecond)->by('hrms-mail-smtp');
        });
    }
}
