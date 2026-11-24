<?php

namespace Tests\Feature;

use App\Models\Meter;
use App\Models\SystemSetting;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MeterSyncScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSettingSeeder::class);
        Queue::fake();
    }

    public function test_it_skips_meters_synced_before_the_configured_frequency(): void
    {
        $meter = Meter::factory()->withSettings()->create([
            'is_simulated' => true,
            'last_synced_at' => now()->subMinutes(5),
        ]);

        SystemSetting::set('sync_frequency_minutes', 15);

        $this->artisan('wattalert:sync')->assertSuccessful();

        $this->assertSame(0, $meter->readings()->count());
    }

    public function test_it_syncs_when_the_frequency_is_reached(): void
    {
        $meter = Meter::factory()->withSettings()->create([
            'is_simulated' => true,
            'last_synced_at' => now()->subMinutes(20),
        ]);

        SystemSetting::set('sync_frequency_minutes', 15);

        $this->artisan('wattalert:sync')->assertSuccessful();

        $this->assertGreaterThanOrEqual(1, $meter->readings()->count());
        $this->assertNotNull($meter->fresh()->last_synced_at);
    }

    public function test_force_option_ignores_the_frequency(): void
    {
        $meter = Meter::factory()->withSettings()->create([
            'is_simulated' => true,
            'last_synced_at' => now(),
        ]);

        $this->artisan('wattalert:sync', ['--force' => true])->assertSuccessful();

        $this->assertGreaterThanOrEqual(1, $meter->readings()->count());
        $this->assertNotNull($meter->fresh()->last_synced_at);
    }
}
