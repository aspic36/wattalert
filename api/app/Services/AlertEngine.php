<?php

namespace App\Services;

use App\Data\ForecastData;
use App\Enums\AlertLevel;
use App\Enums\FcmStatus;
use App\Jobs\SendAlertNotification;
use App\Models\AlertNotification;
use App\Models\Meter;

class AlertEngine
{
    public function evaluate(Meter $meter, ForecastData $forecast, int $cycleId): ?AlertNotification
    {
        $meter->forceFill(['alert_state' => $forecast->level])->save();

        if (! $forecast->level->isAlert()) {
            return null;
        }

        $alreadyNotified = AlertNotification::query()
            ->where('meter_id', $meter->id)
            ->where('cycle_id', $cycleId)
            ->where('threshold', $forecast->level)
            ->where('kind', 'alert')
            ->exists();

        if ($alreadyNotified) {
            return null;
        }

        $notification = AlertNotification::create([
            'user_id' => $meter->user_id,
            'meter_id' => $meter->id,
            'cycle_id' => $cycleId,
            'threshold' => $forecast->level,
            'kind' => 'alert',
            'title' => 'WattAlert',
            'body' => $this->message($meter, $forecast),
        ]);

        SendAlertNotification::dispatch($notification);

        return $notification;
    }

    public function sendDailyReminder(Meter $meter, ForecastData $forecast, int $cycleId): ?AlertNotification
    {
        if (! in_array($forecast->level, [AlertLevel::Urgent, AlertLevel::Critical], true)) {
            return null;
        }

        $alreadyRemindedToday = AlertNotification::query()
            ->where('meter_id', $meter->id)
            ->where('kind', 'reminder')
            ->whereDate('created_at', now()->toDateString())
            ->exists();

        if ($alreadyRemindedToday) {
            return null;
        }

        $notification = AlertNotification::create([
            'user_id' => $meter->user_id,
            'meter_id' => $meter->id,
            'cycle_id' => $cycleId,
            'threshold' => $forecast->level,
            'kind' => 'reminder',
            'title' => 'WattAlert · rappel',
            'body' => $this->message($meter, $forecast),
        ]);

        SendAlertNotification::dispatch($notification);

        return $notification;
    }

    public function retry(AlertNotification $notification): bool
    {
        if ($notification->fcm_status !== FcmStatus::Failed) {
            return false;
        }

        $notification->forceFill(['fcm_status' => FcmStatus::Pending])->save();
        SendAlertNotification::dispatch($notification);

        return true;
    }

    private function message(Meter $meter, ForecastData $forecast): string
    {
        $days = $forecast->daysLeft === null ? null : max(0, (int) floor($forecast->daysLeft));

        return match ($forecast->level) {
            AlertLevel::Info => sprintf('%s : la moitié de votre crédit est consommée.', $meter->label),
            AlertLevel::Warning => sprintf('%s : pensez à recharger, il reste environ %s jours.', $meter->label, $days ?? 3),
            AlertLevel::Urgent => sprintf('%s : recharge urgente, il reste moins de %s jours.', $meter->label, $days ?? 1),
            AlertLevel::Critical => sprintf('%s : coupure imminente, rechargez maintenant.', $meter->label),
            AlertLevel::Comfortable => sprintf('%s : votre crédit est confortable.', $meter->label),
        };
    }
}
