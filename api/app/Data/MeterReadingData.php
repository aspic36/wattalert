<?php

namespace App\Data;

use Carbon\CarbonInterface;

final readonly class MeterReadingData
{
    public function __construct(
        public float $creditKwh,
        public float $consumptionKwh,
        public CarbonInterface $readingAt,
    ) {}
}
