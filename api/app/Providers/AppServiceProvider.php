<?php

namespace App\Providers;

use App\Contracts\MeterDataSource;
use App\Contracts\NotificationSender;
use App\Services\Notifications\FcmNotificationSender;
use App\Services\Notifications\LogNotificationSender;
use App\Services\Simulation\SimulatedMeterDataSource;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        if ($this->app->environment('production')) {
            URL::forceScheme('https');

            if (config('app.debug')) {
                throw new \RuntimeException('APP_DEBUG doit être désactivé en production.');
            }
        }
    }
}
