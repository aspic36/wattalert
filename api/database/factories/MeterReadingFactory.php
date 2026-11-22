<?php

namespace Database\Factories;

use App\Models\Meter;
use App\Models\MeterReading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeterReading>
 */
class MeterReadingFactory extends Factory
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
            'reading_at' => now(),
            'credit_kwh' => 48.6,
            'consumption_kwh' => 5.4,
        ];
    }
}
