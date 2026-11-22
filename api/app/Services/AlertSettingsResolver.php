<?php

namespace App\Services;

use App\Models\AlertSetting;
use App\Models\Meter;
use App\Models\SystemSetting;

class AlertSettingsResolver
{
    public function forMeter(Meter $meter): AlertSetting
    {
        if ($meter->alertSetting !== null) {
            return $meter->alertSetting;
        }

        $settings = $meter->alertSetting()->create([
            'info_pct' => (int) SystemSetting::get('info_pct', 50),
            'warning_pct' => (int) SystemSetting::get('warning_pct', 25),
            'urgent_pct' => (int) SystemSetting::get('urgent_pct', 10),
            'critical_pct' => (int) SystemSetting::get('critical_pct', 5),
            'daily_reminder_time' => (string) SystemSetting::get('daily_reminder_time', '08:00'),
        ]);

        $meter->setRelation('alertSetting', $settings);

        return $settings;
    }
}
