<?php

namespace Tests\Feature;

use App\Models\Meter;
use App\Services\Simulation\SimulatedMeterDataSource;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulationCatchUpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-24 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_generates_one_reading_per_missing_day(): void
    {
        $meter = Meter::factory()->withSettings()->create();
        $meter->readings()->create([
            'reading_at' => now()->subDays(3)->setTime(9, 0),
            'credit_kwh' => 50,
            'consumption_kwh' => 5.4,
        ]);

        $this->artisan('wattalert:simulate-catchup')->assertSuccessful();

        $newReadings = $meter->readings()->where('reading_at', '>', now()->subDays(3))->get();

        $this->assertCount(2, $newReadings);
        $this->assertSame('22/11', $newReadings->first()->reading_at->format('d/m'));
        $this->assertSame('23/11', $meter->latestReading()->reading_at->format('d/m'));
    }

    public function test_daily_consumption_varies_with_the_profile_and_the_day(): void
    {
        $meter = Meter::factory()->withSettings()->create();
        $source = app(SimulatedMeterDataSource::class);

        $values = collect(range(0, 6))->map(
            fn (int $daysAgo) => $source->dailyConsumption($meter, now()->subDays($daysAgo)),
        );

        $this->assertGreaterThan(1, $values->unique()->count());
        $this->assertTrue($values->every(fn (float $value) => $value >= 4 && $value <= 8));
    }
}
