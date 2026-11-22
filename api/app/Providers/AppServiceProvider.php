<?php

namespace App\Providers;

use App\Contracts\MeterDataSource;
use App\Contracts\NotificationSender;
use App\Services\Notifications\LogNotificationSender;
use App\Services\Simulation\SimulatedMeterDataSource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MeterDataSource::class, SimulatedMeterDataSource::class);
        $this->app->bind(NotificationSender::class, LogNotificationSender::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
