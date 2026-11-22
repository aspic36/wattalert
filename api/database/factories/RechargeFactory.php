<?php

namespace Database\Factories;

use App\Enums\RechargeSource;
use App\Models\Meter;
use App\Models\Recharge;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recharge>
 */
class RechargeFactory extends Factory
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
            'recharged_at' => now(),
            'amount_kwh' => 70,
            'credit_after_kwh' => 70,
            'source' => RechargeSource::User,
        ];
    }
}
