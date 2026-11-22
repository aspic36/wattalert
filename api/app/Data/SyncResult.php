<?php

namespace App\Data;

use App\Models\AlertNotification;
use App\Models\Meter;
use App\Models\MeterReading;
use Carbon\CarbonInterface;

final readonly class SyncResult
{
    public function __construct(
        public Meter $meter,
        public MeterReading $reading,
        public ForecastData $forecast,
        public ?AlertNotification $notification,
        public CarbonInterface $syncedAt,
    ) {}
}
