<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Enums\RechargeSource;
use App\Models\Meter;
use App\Models\Recharge;
use App\Models\SystemSetting;
use App\Services\Simulation\SimulatedMeterDataSource;

class SimulatorService
{
    public function __construct(
        private SimulatedMeterDataSource $dataSource,
        private RechargeService $rechargeService,
    ) {}

    public function forceCredit(Meter $meter, float $percent): Meter
    {
        $credit = round((float) $meter->reference_credit_kwh * $percent / 100, 2);

        $meter->readings()->create([
            'reading_at' => now(),
            'credit_kwh' => $credit,
            'consumption_kwh' => 0,
        ]);

        $meter->forceFill(['alert_state' => AlertLevel::Comfortable])->save();

        return $meter->fresh();
    }

    public function advanceDay(Meter $meter): void
    {
        $lastCredit = (float) ($meter->latestReading()?->credit_kwh ?? $meter->reference_credit_kwh);
        $consumption = $this->dataSource->dailyConsumption($meter);

        $meter->readings()->create([
            'reading_at' => now(),
            'credit_kwh' => max(0, round($lastCredit - $consumption, 2)),
            'consumption_kwh' => $consumption,
        ]);
    }

    public function simulateRecharge(Meter $meter, ?float $amountKwh = null): Recharge
    {
        return $this->rechargeService->record(
            $meter,
            $amountKwh ?? (float) SystemSetting::get('demo_reference_credit_kwh', 70),
            now(),
            RechargeSource::Simulation,
        );
    }

    public function reset(Meter $meter): void
    {
        $meter->readings()->delete();
        $meter->recharges()->delete();
        $meter->alertNotifications()->delete();

        $reference = (float) SystemSetting::get('demo_reference_credit_kwh', 70);

        $meter->forceFill([
            'reference_credit_kwh' => $reference,
            'alert_state' => AlertLevel::Comfortable,
            'last_synced_at' => null,
        ])->save();

        $meter->readings()->create([
            'reading_at' => now(),
            'credit_kwh' => $reference,
            'consumption_kwh' => 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Meter $meter, array $data): void
    {
        $profile = $meter->simulationProfile()->firstOrCreate([]);
        $profile->update($data);
    }
}
