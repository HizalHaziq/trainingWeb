<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('media:cleanup --scan-orphans')->hourly()->withoutOverlapping();
Schedule::command('reservations:expire')->everyMinute()->withoutOverlapping();
Schedule::command('notifications:retry')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('payments:reconcile')->dailyAt('02:00')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
