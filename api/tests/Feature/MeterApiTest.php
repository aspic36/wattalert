<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MeterApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_a_user_can_add_a_meter_and_it_is_synchronized_immediately(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/meters', [
            'meter_number' => '0123 4567 8901',
            'label' => 'Maison',
            'usage_type' => 'domicile',
        ])->assertCreated();

        $meter = Meter::findOrFail($response->json('data.id'));

        $this->assertSame('012345678901', $meter->meter_number);
        $this->assertSame($user->id, $meter->user_id);
        $this->assertSame(70.0, (float) $meter->reference_credit_kwh);
        $this->assertTrue($meter->is_simulated);
        $this->assertNotNull($meter->alertSetting);
        $this->assertNotNull($meter->simulationProfile);
        $this->assertGreaterThanOrEqual(2, $meter->readings()->count());
        $response->assertJsonStructure(['data' => ['id', 'credit_kwh', 'forecast' => ['percent', 'days_left', 'alert_state']]]);
    }

    public function test_a_user_only_sees_their_own_meters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $ownMeter = Meter::factory()->create(['user_id' => $user->id]);
        $otherMeter = Meter::factory()->create(['user_id' => $other->id]);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/meters')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownMeter->id);

        $this->withToken($token)->getJson("/api/meters/{$otherMeter->id}")->assertForbidden();
        $this->withToken($token)->putJson("/api/meters/{$otherMeter->id}", ['label' => 'Vol'])->assertForbidden();
        $this->withToken($token)->deleteJson("/api/meters/{$otherMeter->id}")->assertForbidden();
    }

    public function test_sync_returns_the_forecast_and_creates_a_reading(): void
    {
        $meter = Meter::factory()->withSettings()->create(['reference_credit_kwh' => 70]);
        $meter->readings()->create([
            'reading_at' => now()->subMinutes(15),
            'credit_kwh' => 48.6,
            'consumption_kwh' => 5.4,
        ]);
        $token = $meter->user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->postJson("/api/meters/{$meter->id}/sync")
            ->assertOk()
            ->assertJsonStructure([
                'meter_id', 'credit_kwh', 'percent', 'avg_daily_kwh', 'days_left',
                'depletion_date', 'reliability', 'alert_state', 'is_simulated', 'synced_at',
            ])
            ->assertJsonPath('meter_id', $meter->id)
            ->assertJsonPath('reliability', 'provisional');

        $this->assertSame(2, $meter->readings()->count());
    }

    public function test_a_recharge_opens_a_new_cycle_and_resets_the_reference(): void
    {
        $meter = Meter::factory()->withSettings()->create(['reference_credit_kwh' => 70]);
        $meter->readings()->create([
            'reading_at' => now()->subDay(),
            'credit_kwh' => 10,
            'consumption_kwh' => 5.4,
        ]);
        $token = $meter->user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->postJson("/api/meters/{$meter->id}/recharges", [
            'amount_kwh' => 70,
        ])->assertCreated()->assertJsonPath('data.amount_kwh', 70);

        $this->assertSame(80.0, (float) $meter->fresh()->reference_credit_kwh);
        $this->assertSame(AlertLevel::Comfortable, $meter->fresh()->alert_state);
        $this->assertSame(1, $meter->recharges()->count());

        $this->withToken($token)->getJson("/api/meters/{$meter->id}/forecast")
            ->assertOk()
            ->assertJsonPath('data.percent', 100);
    }

    public function test_recharge_validation_rejects_future_and_negative_amounts(): void
    {
        $meter = Meter::factory()->withSettings()->create();
        $token = $meter->user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->postJson("/api/meters/{$meter->id}/recharges", [
            'amount_kwh' => 70,
            'recharged_at' => now()->addDay()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors('recharged_at');

        $this->withToken($token)->postJson("/api/meters/{$meter->id}/recharges", [
            'amount_kwh' => -5,
        ])->assertUnprocessable()->assertJsonValidationErrors('amount_kwh');
    }

    public function test_alert_settings_must_be_decreasing(): void
    {
        $meter = Meter::factory()->withSettings()->create();
        $token = $meter->user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->putJson("/api/meters/{$meter->id}/alert-settings", [
            'info_pct' => 20,
            'warning_pct' => 30,
            'urgent_pct' => 10,
            'critical_pct' => 5,
            'daily_reminder_time' => '08:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('thresholds');

        $this->withToken($token)->putJson("/api/meters/{$meter->id}/alert-settings", [
            'info_pct' => 50,
            'warning_pct' => 25,
            'urgent_pct' => 10,
            'critical_pct' => 5,
            'daily_reminder_time' => '07:30',
        ])->assertOk()->assertJsonPath('data.daily_reminder_time', '07:30');
    }

    public function test_readings_can_be_filtered_by_range(): void
    {
        $meter = Meter::factory()->create();
        $meter->readings()->create(['reading_at' => now()->subDays(2), 'credit_kwh' => 60, 'consumption_kwh' => 5.4]);
        $meter->readings()->create(['reading_at' => now()->subDays(20), 'credit_kwh' => 70, 'consumption_kwh' => 5.4]);
        $token = $meter->user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson("/api/meters/{$meter->id}/readings?range=7d")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->getJson("/api/meters/{$meter->id}/readings?range=30d")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
