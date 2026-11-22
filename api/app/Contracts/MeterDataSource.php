<?php

namespace App\Contracts;

use App\Data\MeterReadingData;
use App\Models\Meter;

interface MeterDataSource
{
    public function read(Meter $meter): MeterReadingData;
}
