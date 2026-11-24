<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('wattalert:sync')->everyMinute()->withoutOverlapping();
Schedule::command('wattalert:simulate-catchup')->hourly()->withoutOverlapping();
Schedule::command('wattalert:reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('wattalert:retry-notifications')->everyTenMinutes()->withoutOverlapping();
