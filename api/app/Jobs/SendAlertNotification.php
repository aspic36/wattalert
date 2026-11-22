<?php

namespace App\Jobs;

use App\Contracts\NotificationSender;
use App\Enums\FcmStatus;
use App\Models\AlertNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAlertNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public AlertNotification $notification) {}

    public function handle(NotificationSender $sender): void
    {
        $sent = $sender->send($this->notification);

        $this->notification->forceFill([
            'fcm_status' => $sent ? FcmStatus::Sent : FcmStatus::Failed,
            'sent_at' => $sent ? now() : null,
        ])->save();
    }

    public function failed(?\Throwable $exception): void
    {
        $this->notification->forceFill([
            'fcm_status' => FcmStatus::Failed,
        ])->save();
    }
}
