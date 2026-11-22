<?php

namespace Database\Factories;

use App\Enums\AlertLevel;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meter>
 */
class MeterFactory extends Factory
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
            'meter_number' => fake()->unique()->numerify('############'),
            'label' => fake()->randomElement(['Maison', 'Boutique', 'Restaurant', 'Atelier']),
            'usage_type' => fake()->randomElement(['domicile', 'boutique', 'restaurant', 'atelier']),
            'is_simulated' => true,
            'reference_credit_kwh' => 70,
            'alert_state' => AlertLevel::Comfortable,
            'last_synced_at' => null,
        ];
    }

    public function withSettings(): static
    {
        return $this->afterCreating(function (Meter $meter) {
            $meter->alertSetting()->create([]);
            $meter->simulationProfile()->create([]);
        });
    }
}
