<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

$periodExpiryTime = (string) config('hrms_notifications.period_expiry.schedule_time', '08:00');
Schedule::command('hrms:notify-period-expiry')
    ->dailyAt($periodExpiryTime)
    ->withoutOverlapping();
