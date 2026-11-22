<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Models\AlertNotification;
use App\Models\Meter;
use App\Models\User;

class AdminStatsService
{
    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $alertsPerDay = AlertNotification::query()
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get()
            ->groupBy(fn (AlertNotification $notification) => $notification->created_at->toDateString())
            ->map(fn ($alerts) => $alerts->count());

        $distribution = Meter::query()
            ->selectRaw('alert_state, count(*) as total')
            ->groupBy('alert_state')
            ->pluck('total', 'alert_state');

        $states = [];

        foreach (AlertLevel::cases() as $level) {
            $states[$level->value] = (int) ($distribution[$level->value] ?? 0);
        }

        return [
            'users' => User::query()->count(),
            'meters' => Meter::query()->count(),
            'alerts_24h' => AlertNotification::query()->where('created_at', '>=', now()->subDay())->count(),
            'critical_meters' => Meter::query()->where('alert_state', AlertLevel::Critical->value)->count(),
            'alerts_per_day' => collect(range(6, 0))
                ->mapWithKeys(fn (int $daysAgo) => [
                    now()->subDays($daysAgo)->toDateString() => (int) ($alertsPerDay[now()->subDays($daysAgo)->toDateString()] ?? 0),
                ]),
            'meter_distribution' => $states,
        ];
    }
}
