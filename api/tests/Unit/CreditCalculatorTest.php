<?php

namespace Tests\Unit;

use App\Enums\AlertLevel;
use App\Enums\ForecastReliability;
use App\Models\AlertSetting;
use App\Models\MeterReading;
use App\Services\CreditCalculator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CreditCalculatorTest extends TestCase
{
    private CreditCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new CreditCalculator;
        Carbon::setTestNow('2026-11-21 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_computes_the_percentage_from_the_reference_credit(): void
    {
        $this->assertSame(69.4, $this->calculator->percent(48.6, 70));
        $this->assertSame(100.0, $this->calculator->percent(70, 70));
        $this->assertSame(0.0, $this->calculator->percent(20, 0));
    }

    public function test_it_averages_consumption_per_day_over_the_window(): void
    {
        $readings = new Collection([
            $this->reading(-9, 5.0),
            $this->reading(-6, 4.0),
            $this->reading(-6, 2.0),
            $this->reading(-3, 6.0),
            $this->reading(0, 5.0),
        ]);

        $this->assertSame(5.67, $this->calculator->averageDailyConsumption($readings, 7));
        $this->assertSame(3, $this->calculator->daysWithData($readings, 7));
        $this->assertSame(5.5, $this->calculator->averageDailyConsumption($readings, 30));
    }

    public function test_it_estimates_days_left_and_depletion_date(): void
    {
        $daysLeft = $this->calculator->daysLeft(48.6, 5.4);

        $this->assertSame(9.0, $daysLeft);
        $this->assertSame('2026-11-30', $this->calculator->depletionDate($daysLeft)?->toDateString());
        $this->assertNull($this->calculator->daysLeft(48.6, 0));
        $this->assertNull($this->calculator->depletionDate(null));
    }

    public function test_it_flags_provisional_and_indeterminate_forecasts(): void
    {
        $this->assertSame(ForecastReliability::Normal, $this->calculator->reliability(7, 5.4));
        $this->assertSame(ForecastReliability::Provisional, $this->calculator->reliability(2, 5.4));
        $this->assertSame(ForecastReliability::Indeterminate, $this->calculator->reliability(7, 0));
    }

    public function test_it_maps_percentages_to_alert_levels(): void
    {
        $settings = new AlertSetting([
            'info_pct' => 50,
            'warning_pct' => 25,
            'urgent_pct' => 10,
            'critical_pct' => 5,
        ]);

        $this->assertSame(AlertLevel::Comfortable, $this->calculator->levelFor(69, 9, $settings));
        $this->assertSame(AlertLevel::Info, $this->calculator->levelFor(50, 8, $settings));
        $this->assertSame(AlertLevel::Warning, $this->calculator->levelFor(25, 4, $settings));
        $this->assertSame(AlertLevel::Urgent, $this->calculator->levelFor(10, 2, $settings));
        $this->assertSame(AlertLevel::Critical, $this->calculator->levelFor(5, 1, $settings));
        $this->assertSame(AlertLevel::Critical, $this->calculator->levelFor(30, 0.5, $settings));
    }

    private function reading(int $daysAgo, float $consumption): MeterReading
    {
        return new MeterReading([
            'reading_at' => now()->addDays($daysAgo),
            'consumption_kwh' => $consumption,
            'credit_kwh' => 50,
        ]);
    }
}
