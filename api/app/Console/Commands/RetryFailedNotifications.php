<?php

namespace App\Console\Commands;

use App\Enums\FcmStatus;
use App\Models\AlertNotification;
use App\Services\AlertEngine;
use Illuminate\Console\Command;

class RetryFailedNotifications extends Command
{
    protected $signature = 'wattalert:retry-notifications';

    protected $description = 'Relance l’envoi des notifications dont la remise a échoué';

    public function handle(AlertEngine $alertEngine): int
    {
        $notifications = AlertNotification::query()
            ->where('fcm_status', FcmStatus::Failed)
            ->where('created_at', '<=', now()->subMinutes(10))
            ->get();

        $retried = 0;

        foreach ($notifications as $notification) {
            if ($alertEngine->retry($notification)) {
                $retried++;
            }
        }

        $this->info(sprintf('%d notification(s) relancée(s).', $retried));

        return self::SUCCESS;
    }
}
