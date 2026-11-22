<?php

namespace App\Data;

use App\Enums\AlertLevel;
use App\Enums\ForecastReliability;
use Carbon\CarbonInterface;

final readonly class ForecastData
{
    public function __construct(
        public float $percent,
        public float $avgDailyKwh,
        public ?float $daysLeft,
        public ?CarbonInterface $depletionDate,
        public ForecastReliability $reliability,
        public AlertLevel $level,
    ) {}
}
