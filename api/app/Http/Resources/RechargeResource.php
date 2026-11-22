<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RechargeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'recharged_at' => $this->recharged_at?->toIso8601String(),
            'amount_kwh' => (float) $this->amount_kwh,
            'credit_after_kwh' => (float) $this->credit_after_kwh,
            'source' => $this->source->value,
        ];
    }
}
