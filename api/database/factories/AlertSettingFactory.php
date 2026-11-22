<?php

namespace Database\Factories;

use App\Models\AlertSetting;
use App\Models\Meter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlertSetting>
 */
class AlertSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'meter_id' => Meter::factory(),
            'info_pct' => 50,
            'warning_pct' => 25,
            'urgent_pct' => 10,
            'critical_pct' => 5,
            'daily_reminder_time' => '08:00',
        ];
    }
}
