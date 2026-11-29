<?php

namespace Database\Factories;

use App\Models\SecurityEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SecurityEvent>
 */
class SecurityEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'login_failed',
            'user_id' => null,
            'ip' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'details' => [],
            'created_at' => now(),
        ];
    }
}
