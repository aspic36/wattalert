<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Enums\ForecastReliability;
use App\Models\AlertSetting;
use App\Models\MeterReading;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class CreditCalculator
{
    public const MIN_DAYS_FOR_FORECAST = 3;

    public function percent(float $creditKwh, float $referenceKwh): float
    {
        if ($referenceKwh <= 0) {
            return 0.0;
        }

        return round(max(0, $creditKwh) / $referenceKwh * 100, 1);
    }

    /**
     * @param  Collection<int, MeterReading>  $readings
     */
    public function averageDailyConsumption(Collection $readings, int $windowDays): float
    {
        $threshold = now()->subDays($windowDays);

        /** @var array<string, float> $byDay */
        $byDay = [];

        foreach ($readings as $reading) {
            if ($reading->reading_at->lt($threshold)) {
                continue;
            }

            $day = $reading->reading_at->toDateString();
            $byDay[$day] = ($byDay[$day] ?? 0) + (float) $reading->consumption_kwh;
        }

        if ($byDay === []) {
            return 0.0;
        }

        return round(array_sum($byDay) / count($byDay), 2);
    }

    /**
     * @param  Collection<int, MeterReading>  $readings
     */
    public function daysWithData(Collection $readings, int $windowDays): int
    {
        $threshold = now()->subDays($windowDays);

        return $readings
            ->filter(fn (MeterReading $reading) => $reading->reading_at->gte($threshold))
            ->map(fn (MeterReading $reading) => $reading->reading_at->toDateString())
            ->unique()
            ->count();
    }

    public function daysLeft(float $creditKwh, float $avgDailyKwh): ?float
    {
        if ($avgDailyKwh <= 0) {
            return null;
        }

        return round(max(0, $creditKwh) / $avgDailyKwh, 1);
    }

    public function reliability(int $daysWithData, float $avgDailyKwh): ForecastReliability
    {
        if ($avgDailyKwh <= 0) {
            return ForecastReliability::Indeterminate;
        }

        if ($daysWithData < self::MIN_DAYS_FOR_FORECAST) {
            return ForecastReliability::Provisional;
        }

        return ForecastReliability::Normal;
    }

    public function depletionDate(?float $daysLeft): ?CarbonInterface
    {
        if ($daysLeft === null) {
            return null;
        }

        return now()->addDays((int) floor($daysLeft))->startOfDay();
    }

    public function levelFor(float $percent, ?float $daysLeft, AlertSetting $settings): AlertLevel
    {
        if ($percent <= $settings->critical_pct || ($daysLeft !== null && $daysLeft < 1)) {
            return AlertLevel::Critical;
        }

        if ($percent <= $settings->urgent_pct) {
            return AlertLevel::Urgent;
        }

        if ($percent <= $settings->warning_pct) {
            return AlertLevel::Warning;
        }

        if ($percent <= $settings->info_pct) {
            return AlertLevel::Info;
        }

        return AlertLevel::Comfortable;
    }
}
