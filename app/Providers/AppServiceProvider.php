<?php

namespace App\Providers;

use App\Database\OdbcConnector;
use App\Models\HrmsEmployee;
use App\Observers\HrmsEmployeeObserver;
use App\Support\HrmsValidationAttributes;
use App\Validation\HrmsFriendlyValidator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Laravel has no built-in ODBC driver; bind PDO_ODBC for the "access" connection.
        $this->app->bind('db.connector.odbc', OdbcConnector::class);

        Connection::resolverFor('odbc', function ($connection, $database, $prefix, $config) {
            return new Connection($connection, $database, $prefix, $config);
        });
    }

    public function boot(): void
    {
        HrmsEmployee::observe(HrmsEmployeeObserver::class);

        // Friendly labels for nested Livewire/Filament keys (no "data." / "trainingForm." in messages).
        Validator::resolver(function ($translator, $data, $rules, $messages, $attributes) {
            return new HrmsFriendlyValidator(
                $translator,
                $data,
                $rules,
                $messages,
                array_merge(HrmsValidationAttributes::all(), $attributes)
            );
        });

        // Keep signed URLs (Livewire /livewire/upload-file) on https when APP_URL is https.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Debugbar on every Livewire update makes the first post-load click feel frozen.
        if (
            class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)
            && (request()->is('livewire/*') || request()->headers->has('X-Livewire'))
        ) {
            \Barryvdh\Debugbar\Facades\Debugbar::disable();
        }

        RateLimiter::for('hrms-mail-send', function () {
            $perSecond = (int) config('hrms_notifications.mail_rate_per_second', 1);

            return Limit::perSecond($perSecond)->by('hrms-mail-smtp');
        });
    }
}
