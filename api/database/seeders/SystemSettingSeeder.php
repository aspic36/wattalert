<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private array $settings = [
        'info_pct' => '50',
        'warning_pct' => '25',
        'urgent_pct' => '10',
        'critical_pct' => '5',
        'daily_reminder_time' => '08:00',
        'forecast_window_days' => '7',
        'sync_frequency_minutes' => '15',
        'demo_reference_credit_kwh' => '70',
        'simulation_profile' => 'medium',
        'notifications_enabled' => '1',
        'show_simulation_badge' => '1',
        'firebase_project_id' => 'wattalert-pfe',
    ];

    public function run(): void
    {
        foreach ($this->settings as $key => $value) {
            SystemSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
