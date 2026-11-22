<?php

namespace Tests\Feature;

use App\Enums\AlertLevel;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Meter;
use App\Models\User;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSettingSeeder::class);
        Queue::fake();
    }

    public function test_admin_routes_are_restricted(): void
    {
        $this->getJson('/api/admin/stats')->assertUnauthorized();

        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/admin/stats')->assertForbidden();
    }

    public function test_admin_can_read_dashboard_stats(): void
    {
        $adminToken = $this->adminToken();
        Meter::factory()->withSettings()->create(['alert_state' => AlertLevel::Critical]);

        $this->withToken($adminToken)->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonPath('users', 2)
            ->assertJsonPath('meters', 1)
            ->assertJsonPath('critical_meters', 1)
            ->assertJsonPath('meter_distribution.critical', 1)
            ->assertJsonStructure([
                'users', 'meters', 'alerts_24h', 'critical_meters',
                'alerts_per_day', 'meter_distribution' => ['comfortable', 'info', 'warning', 'urgent', 'critical'],
            ]);
    }

    public function test_admin_can_manage_users_and_revoke_their_tokens(): void
    {
        $adminToken = $this->adminToken();
        $user = User::factory()->create();

        $this->withToken($adminToken)->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withToken($adminToken)->patchJson("/api/admin/users/{$user->id}", [
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'role' => 'user',
            'status' => 'suspended',
            'password' => 'NewPass!2026',
        ])->assertOk()->assertJsonPath('data.status', 'suspended');

        $this->assertSame(UserStatus::Suspended, $user->fresh()->status);
        $this->assertTrue(Hash::check('NewPass!2026', $user->fresh()->password));
    }

    public function test_admin_can_pilot_the_simulator(): void
    {
        $adminToken = $this->adminToken();
        $meter = Meter::factory()->withSettings()->create(['reference_credit_kwh' => 70]);
        $meter->readings()->create(['reading_at' => now()->subDays(3), 'credit_kwh' => 60, 'consumption_kwh' => 5.4]);

        $this->withToken($adminToken)
            ->postJson("/api/admin/simulator/{$meter->id}/force", ['percent' => 25])
            ->assertOk();

        $this->assertSame(17.5, (float) $meter->latestReading()->credit_kwh);

        $this->withToken($adminToken)
            ->postJson("/api/admin/simulator/{$meter->id}/advance-day", [])
            ->assertOk();

        $this->assertLessThan(17.5, (float) $meter->latestReading()->credit_kwh);

        $this->withToken($adminToken)
            ->postJson("/api/admin/simulator/{$meter->id}/recharge", ['amount_kwh' => 70])
            ->assertOk();

        $this->assertSame(1, $meter->recharges()->count());

        $this->withToken($adminToken)
            ->postJson("/api/admin/simulator/{$meter->id}/reset", [])
            ->assertOk();

        $this->assertSame(0, $meter->recharges()->count());
        $this->assertSame(70.0, (float) $meter->fresh()->reference_credit_kwh);
    }

    public function test_admin_can_update_system_settings(): void
    {
        $adminToken = $this->adminToken();

        $this->withToken($adminToken)->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('forecast_window_days', '7');

        $this->withToken($adminToken)->putJson('/api/admin/settings', [
            'forecast_window_days' => 14,
            'daily_reminder_time' => '07:30',
        ])->assertOk()->assertJsonPath('daily_reminder_time', '07:30');

        $this->withToken($adminToken)->putJson('/api/admin/settings', [
            'forecast_window_days' => 8,
        ])->assertUnprocessable()->assertJsonValidationErrors('forecast_window_days');
    }

    private function adminToken(): string
    {
        return User::factory()->create(['role' => UserRole::Admin])->createToken('admin')->plainTextToken;
    }
}
