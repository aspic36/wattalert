<?php

namespace App\Services\Simulation;

use App\Models\Meter;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class SimulationCatchUpService
{
    private const MAX_DAYS = 90;

    public function __construct(private SimulatedMeterDataSource $dataSource) {}

    public function fill(Meter $meter): int
    {
        $lastReading = $meter->latestReading();

        $start = $lastReading?->reading_at
            ? $lastReading->reading_at->copy()->startOfDay()->addDay()
            : now()->copy()->subDays(14)->startOfDay();

        $end = now()->copy()->startOfDay()->subDay();

        if ($start->gt($end)) {
            return 0;
        }

        /** @var Collection<string, float> $rechargesByDay */
        $rechargesByDay = $meter->recharges()->get()->mapWithKeys(
            fn ($recharge) => [$recharge->recharged_at->toDateString() => (float) $recharge->credit_after_kwh],
        );

        $credit = (float) ($lastReading?->credit_kwh ?? $meter->reference_credit_kwh);
        $created = 0;

        for ($day = $start->copy(); $day->lte($end) && $created < self::MAX_DAYS; $day->addDay()) {
            $key = $day->toDateString();
            $recharged = $rechargesByDay->has($key);
            $consumption = $recharged
                ? 0.0
                : $this->dataSource->dailyConsumption($meter, $day);

            if ($recharged) {
                $credit = (float) $rechargesByDay->get($key);
            } else {
                $credit = max(0, round($credit - $consumption, 2));
            }

            $meter->readings()->create([
                'reading_at' => $this->atTime($day, 9),
                'credit_kwh' => $credit,
                'consumption_kwh' => $consumption,
            ]);

            $created++;
        }

        return $created;
    }

    private function atTime(CarbonInterface $day, int $hour): CarbonInterface
    {
        return $day->copy()->setTime($hour, 0);
    }
}
