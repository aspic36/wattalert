<?php

namespace App\Services\Simulation;

use App\Contracts\MeterDataSource;
use App\Data\MeterReadingData;
use App\Enums\SimulationLevel;
use App\Models\Meter;
use App\Models\SimulationProfile;
use Carbon\CarbonInterface;
use Random\Engine\Mt19937;
use Random\Randomizer;

class SimulatedMeterDataSource implements MeterDataSource
{
    public function read(Meter $meter): MeterReadingData
    {
        $profile = $this->profileFor($meter);
        $lastReading = $meter->latestReading();
        $baseCredit = (float) ($lastReading?->credit_kwh ?? $meter->reference_credit_kwh);

        $elapsedMinutes = $lastReading?->reading_at
            ? max(1, (int) $lastReading->reading_at->diffInMinutes(now()))
            : 15;

        $simulatedDays = min(1.0, $elapsedMinutes * max(1, $profile->speed_factor) / 1440);
        $consumption = round($this->dailyConsumption($meter) * $simulatedDays, 2);
        $credit = max(0, round($baseCredit - $consumption, 2));

        return new MeterReadingData($credit, $consumption, now());
    }

    public function dailyConsumption(Meter $meter, ?CarbonInterface $date = null): float
    {
        $date ??= now();
        $profile = $this->profileFor($meter);
        $daily = $profile->profile->dailyKwh();

        if ($profile->evening_peak) {
            $daily *= 1.2;
        }

        if ($profile->noise_pct > 0) {
            $randomizer = new Randomizer(new Mt19937($this->seedFor($meter, $profile, $date)));
            $noise = $randomizer->getInt(-$profile->noise_pct, $profile->noise_pct) / 100;
            $daily *= 1 + $noise;
        }

        return round($daily, 2);
    }

    private function profileFor(Meter $meter): SimulationProfile
    {
        return $meter->simulationProfile ?? new SimulationProfile([
            'profile' => SimulationLevel::Medium,
            'evening_peak' => true,
            'noise_pct' => 10,
            'speed_factor' => 1,
            'is_active' => true,
        ]);
    }

    private function seedFor(Meter $meter, SimulationProfile $profile, CarbonInterface $date): int
    {
        $base = $profile->seed ?? (int) $meter->id;

        return $base + (int) $date->format('z') + ((int) $date->format('Y') * 31);
    }
}
