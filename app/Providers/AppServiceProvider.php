<?php

namespace App\Providers;

use App\Models\HrmsEmployee;
use App\Observers\HrmsEmployeeObserver;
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
    }
}
