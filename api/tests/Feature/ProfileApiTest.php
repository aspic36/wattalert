<?php

namespace Tests\Feature;

use App\Models\AlertNotification;
use App\Models\DeviceToken;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_stats_are_returned(): void
    {
        $user = User::factory()->create();
        $meter = Meter::factory()->withSettings()->create(['user_id' => $user->id]);
        $meter->readings()->create([
            'reading_at' => now()->subDays(2),
            'credit_kwh' => 60,
            'consumption_kwh' => 5.4,
        ]);
        AlertNotification::factory()->create([
            'user_id' => $user->id,
            'meter_id' => $meter->id,
        ]);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/me/stats')
            ->assertOk()
            ->assertJsonPath('meters_count', 1)
            ->assertJsonPath('total_consumption_kwh', 5.4)
            ->assertJsonPath('alerts_received', 1)
            ->assertJsonStructure(['average_autonomy_days']);
    }

    public function test_devices_can_be_listed_and_disconnected(): void
    {
        $user = User::factory()->create();
        $device = DeviceToken::factory()->create([
            'user_id' => $user->id,
            'fcm_token' => 'abcdefgh-long-token',
        ]);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/devices')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.token_preview', 'abcdefgh…')
            ->assertJsonMissing(['fcm_token' => 'abcdefgh-long-token']);

        $this->withToken($token)->deleteJson('/api/devices')->assertOk();
        $this->assertDatabaseCount('device_tokens', 0);
        $this->assertNotNull($device->id);
    }

    public function test_account_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $meter = Meter::factory()->create(['user_id' => $user->id]);
        DeviceToken::factory()->create(['user_id' => $user->id]);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/me')->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('meters', ['id' => $meter->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('device_tokens', 0);
    }
}
