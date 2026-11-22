<?php

namespace App\Providers;

use App\Contracts\MeterDataSource;
use App\Contracts\NotificationSender;
use App\Services\Notifications\FcmNotificationSender;
use App\Services\Notifications\LogNotificationSender;
use App\Services\Simulation\SimulatedMeterDataSource;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MeterDataSource::class, SimulatedMeterDataSource::class);
        $this->app->bind(NotificationSender::class, function () {
            $projectId = (string) config('services.fcm.project_id');
            $serviceAccountPath = (string) config('services.fcm.service_account');

            if ($projectId !== '' && $serviceAccountPath !== '' && is_file($serviceAccountPath)) {
                return new FcmNotificationSender;
            }

            return new LogNotificationSender;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
