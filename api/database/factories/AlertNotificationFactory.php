<?php

namespace Database\Factories;

use App\Enums\AlertLevel;
use App\Enums\FcmStatus;
use App\Models\AlertNotification;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlertNotification>
 */
class AlertNotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'meter_id' => Meter::factory(),
            'cycle_id' => 0,
            'threshold' => AlertLevel::Info,
            'kind' => 'alert',
            'title' => 'WattAlert',
            'body' => 'La moitié de votre crédit est consommée.',
            'sent_at' => now(),
            'fcm_status' => FcmStatus::Sent,
            'read_at' => null,
        ];
    }
}
