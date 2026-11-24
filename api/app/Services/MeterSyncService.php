<?php

namespace App\Services;

use App\Contracts\MeterDataSource;
use App\Data\ForecastData;
use App\Data\SyncResult;
use App\Models\Meter;
use App\Models\SystemSetting;
use App\Services\Simulation\SimulationCatchUpService;

class MeterSyncService
{
    public function __construct(
        private MeterDataSource $dataSource,
        private CreditCalculator $calculator,
        private AlertSettingsResolver $settingsResolver,
        private AlertEngine $alertEngine,
        private SimulationCatchUpService $catchUpService,
    ) {}

    public function sync(Meter $meter): SyncResult
    {
        $this->catchUpService->fill($meter);

        $data = $this->dataSource->read($meter);

        $reading = $meter->readings()->create([
            'reading_at' => $data->readingAt,
            'credit_kwh' => $data->creditKwh,
            'consumption_kwh' => $data->consumptionKwh,
        ]);

        $meter->forceFill(['last_synced_at' => now()])->save();

        $forecast = $this->forecastFor($meter);
        $cycleId = (int) ($meter->latestRecharge()?->id ?? 0);

        $notification = $this->alertEngine->evaluate($meter, $forecast, $cycleId);

        return new SyncResult($meter, $reading, $forecast, $notification, now());
    }

    public function forecastFor(Meter $meter): ForecastData
    {
        $latestReading = $meter->latestReading();
        $creditKwh = (float) ($latestReading?->credit_kwh ?? $meter->reference_credit_kwh);

        $window = (int) SystemSetting::get('forecast_window_days', 7);
        $readings = $meter->readings()->get();

        $avgDailyKwh = $this->calculator->averageDailyConsumption($readings, $window);
        $daysWithData = $this->calculator->daysWithData($readings, $window);
        $percent = $this->calculator->percent($creditKwh, (float) $meter->reference_credit_kwh);
        $daysLeft = $this->calculator->daysLeft($creditKwh, $avgDailyKwh);
        $settings = $this->settingsResolver->forMeter($meter);

        return new ForecastData(
            percent: $percent,
            avgDailyKwh: $avgDailyKwh,
            daysLeft: $daysLeft,
            depletionDate: $this->calculator->depletionDate($daysLeft),
            reliability: $this->calculator->reliability($daysWithData, $avgDailyKwh),
            level: $this->calculator->levelFor($percent, $daysLeft, $settings),
        );
    }
}
