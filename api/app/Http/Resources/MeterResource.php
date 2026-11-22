<?php

namespace App\Http\Resources;

use App\Services\MeterSyncService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $forecast = app(MeterSyncService::class)->forecastFor($this->resource);
        $latestReading = $this->resource->latestReading();

        return [
            'id' => $this->id,
            'meter_number' => $this->meter_number,
            'label' => $this->label,
            'usage_type' => $this->usage_type,
            'is_simulated' => $this->is_simulated,
            'reference_credit_kwh' => (float) $this->reference_credit_kwh,
            'credit_kwh' => (float) ($latestReading?->credit_kwh ?? $this->reference_credit_kwh),
            'alert_state' => $this->alert_state->value,
            'last_synced_at' => $this->last_synced_at?->toIso8601String(),
            'forecast' => new ForecastResource($forecast),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
