<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeterReadingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reading_at' => $this->reading_at?->toIso8601String(),
            'credit_kwh' => (float) $this->credit_kwh,
            'consumption_kwh' => (float) $this->consumption_kwh,
        ];
    }
}
