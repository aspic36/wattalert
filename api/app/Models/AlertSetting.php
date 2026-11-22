<?php

namespace App\Models;

use Database\Factories\AlertSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['meter_id', 'info_pct', 'warning_pct', 'urgent_pct', 'critical_pct', 'daily_reminder_time'])]
class AlertSetting extends Model
{
    /** @use HasFactory<AlertSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'info_pct' => 'integer',
            'warning_pct' => 'integer',
            'urgent_pct' => 'integer',
            'critical_pct' => 'integer',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
