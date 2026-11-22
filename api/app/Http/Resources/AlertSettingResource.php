<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AlertSettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'info_pct' => $this->info_pct,
            'warning_pct' => $this->warning_pct,
            'urgent_pct' => $this->urgent_pct,
            'critical_pct' => $this->critical_pct,
            'daily_reminder_time' => substr((string) $this->daily_reminder_time, 0, 5),
        ];
    }
}
