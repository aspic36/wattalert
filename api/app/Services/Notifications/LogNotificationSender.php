<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationSender;
use App\Models\AlertNotification;
use Illuminate\Support\Facades\Log;

class LogNotificationSender implements NotificationSender
{
    public function send(AlertNotification $notification): bool
    {
        Log::info('Notification WattAlert', [
            'notification_id' => $notification->id,
            'meter_id' => $notification->meter_id,
            'threshold' => $notification->threshold->value,
            'title' => $notification->title,
            'body' => $notification->body,
        ]);

        return true;
    }
}
