<?php

namespace App\Http\Resources;

use App\Data\ForecastData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ForecastData $resource
 */
class ForecastResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'percent' => $this->resource->percent,
            'avg_daily_kwh' => $this->resource->avgDailyKwh,
            'days_left' => $this->resource->daysLeft,
            'depletion_date' => $this->resource->depletionDate?->toDateString(),
            'reliability' => $this->resource->reliability->value,
            'alert_state' => $this->resource->level->value,
        ];
    }
}
