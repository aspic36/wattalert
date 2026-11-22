<?php

namespace Database\Factories;

use App\Enums\SimulationLevel;
use App\Models\Meter;
use App\Models\SimulationProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SimulationProfile>
 */
class SimulationProfileFactory extends Factory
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
            'profile' => SimulationLevel::Medium,
            'evening_peak' => true,
            'noise_pct' => 10,
            'speed_factor' => 1,
            'is_active' => true,
            'seed' => null,
        ];
    }
}
